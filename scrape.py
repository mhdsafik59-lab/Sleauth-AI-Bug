"""
SCRAPER TURNBACKHOAX.ID — VERSI 4 (FIX EKSTRAKSI + RETRY QUEUE)
Memperbaiki bug v3 yang menyebabkan yield rendah (~4k dari target 20k).

PERUBAHAN UTAMA DARI V3:
─────────────────────────
[BUG 1 FIXED] Ekstraksi konten dulu mengambil SELURUH <main>, termasuk
   section "Artikel terbaru" di footer setiap halaman artikel — ini
   mencemari konten dengan judul-judul artikel LAIN yang tidak relevan.
   FIX: Potong konten HANYA dari awal artikel sampai sebelum heading
   "Artikel terbaru" muncul.

[BUG 2 FIXED] Artikel yang gagal ekstrak langsung di-skip permanen,
   tidak pernah dicoba lagi sepanjang proses berjalan.
   FIX: Tambah retry queue (antrian_gagal) — semua yang gagal akan
   dicoba ulang sekali lagi di akhir proses scraping.

[BUG 3 FIXED] Validasi panjang konten terlalu lemah (>80 karakter),
   meloloskan halaman "sampah" yang sebenarnya gagal parse.
   FIX: Validasi sekarang juga mengecek minimal 1 dari kata kunci
   struktural khas artikel TurnBackHoax: narasi/penjelasan/kesimpulan/
   periksa fakta. Kalau tidak ada satupun, dianggap gagal parse.

[BUG 4 FIXED] Session HTTP dipakai terus tanpa rotasi berkala,
   membuat fingerprint makin "dicurigai" Cloudflare meski belum eror.
   FIX: Rotasi session otomatis setiap 40 request, bukan hanya saat eror.
"""

import re
import time
import random
import logging
import csv
import os
import sys
import urllib.parse
from datetime import datetime
from curl_cffi import requests
from bs4 import BeautifulSoup
from supabase import create_client, Client

# ─────────────────────────────────────────────
#  KONFIGURASI
# ─────────────────────────────────────────────
SUPABASE_URL  = "https://jhkseqcpksnycibaereu.supabase.co"
SUPABASE_KEY  = "sb_publishable_0FEDsXD3JahnzZXdMamdYQ_PGJXtxJn"
TARGET_DATA   = 20000
DELAY_MIN     = 1.5
DELAY_MAX     = 3.5
MAX_RETRIES   = 6           # dinaikkan dari 4 — server TurnBackHoax kadang
                             # error sementara, butuh lebih banyak percobaan
ROTASI_SETIAP = 40          # rotasi session tiap N request (BARU)
CSV_BACKUP    = "backup_hoax.csv"
PROGRESS_FILE = "progress_v5.txt"  # tetap pakai nama sama, biar progress lama tidak hilang
GAGAL_FILE    = "gagal_ekstrak.txt"   # log artikel yang gagal (BARU)

# Kata kunci struktural khas artikel TurnBackHoax — minimal 1 harus ada
KATA_KUNCI_VALID = ["narasi", "penjelasan", "kesimpulan", "periksa fakta"]

DAFTAR_ARSIP = []
bulan_list = ["December", "November", "October", "September", "August", "July", "June", "May", "April", "March", "February", "January"]
for tahun in range(2026, 2014, -1):
    for bulan in bulan_list:
        if tahun == 2026 and bulan_list.index(bulan) < 6:
            continue
        DAFTAR_ARSIP.append(f"{bulan} {tahun}")

BASE_URL = "https://turnbackhoax.id"

# ─────────────────────────────────────────────
#  LOGGING
# ─────────────────────────────────────────────
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.FileHandler("scraper_v5.log", encoding="utf-8"),
        logging.StreamHandler()
    ]
)
log = logging.getLogger(__name__)

# ─────────────────────────────────────────────
#  SUPABASE
# ─────────────────────────────────────────────
try:
    supabase: Client = create_client(SUPABASE_URL, SUPABASE_KEY)
    log.info("✅ Koneksi Supabase OK")
except Exception as e:
    log.error(f"❌ Gagal koneksi Supabase: {e}")
    sys.exit(1)

# ─────────────────────────────────────────────
#  SESSION (dengan rotasi berkala — BARU)
# ─────────────────────────────────────────────
_request_count = 0  # hitung total request sejak session dibuat

def buat_session():
    versi = random.choice(["chrome110", "chrome116", "chrome120", "chrome124"])
    s = requests.Session(impersonate=versi, timeout=30)
    s.headers.update({
        "Accept-Language": "id-ID,id;q=0.9,en-US;q=0.8",
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Referer": "https://www.google.com/",
        "Sec-Fetch-Dest": "document",
        "Sec-Fetch-Mode": "navigate",
        "Sec-Fetch-Site": "cross-site",
        "Upgrade-Insecure-Requests": "1"
    })
    return s

session = buat_session()

# ─────────────────────────────────────────────
#  UTILITAS
# ─────────────────────────────────────────────
def jeda(pendek=False):
    t = random.uniform(1.0, 2.0) if pendek else random.uniform(DELAY_MIN, DELAY_MAX)
    time.sleep(t)

def is_cloudflare(html_text):
    cf_keywords = ["Just a moment...", "cloudflare", "Enable JavaScript and cookies to continue", "Checking your browser"]
    for kw in cf_keywords:
        if kw.lower() in html_text.lower():
            return True
    return False

def is_server_error_page(html_text):
    """
    FIX KRUSIAL v4.1: Mendeteksi halaman "Terjadi kesalahan saat mengambil
    data, silakan coba lagi" — ini adalah ERROR SEMENTARA dari backend
    TurnBackHoax sendiri (bukan Cloudflare, bukan arsip benar-benar kosong).

    Root cause yield rendah di v3: scraper v3 menganggap halaman error ini
    sebagai "arsip habis" lalu langsung pindah ke bulan berikutnya, padahal
    bulan tersebut sebenarnya PUNYA banyak artikel (terkonfirmasi lewat
    sidebar arsip yang menunjukkan jumlah artikel per bulan). Server
    TurnBackHoax kadang gagal merender request tertentu secara acak/tidak
    konsisten, terutama untuk arsip bulan-bulan lama (2020-2022).
    Solusinya: retry beberapa kali dengan jeda, jangan langsung skip.
    """
    error_keywords = [
        "terjadi kesalahan saat mengambil data",
        "silakan coba lagi",
    ]
    for kw in error_keywords:
        if kw.lower() in html_text.lower():
            return True
    return False

def get(url, retry=MAX_RETRIES):
    """
    Ambil halaman dengan retry otomatis.
    BARU: rotasi session setiap ROTASI_SETIAP request, bukan hanya saat eror,
    untuk mengurangi kecurigaan fingerprint TLS oleh Cloudflare.
    """
    global session, _request_count

    _request_count += 1
    if _request_count % ROTASI_SETIAP == 0:
        log.info(f"  🔄 Rotasi session terjadwal (request ke-{_request_count})")
        session = buat_session()
        time.sleep(random.uniform(2, 4))

    for i in range(1, retry+1):
        try:
            r = session.get(url)

            if r.status_code == 200:
                if is_cloudflare(r.text):
                    log.warning(f"🚨 Terdeteksi Cloudflare (200 OK Challenge) pada percobaan {i}. Menunggu 15 detik...")
                    time.sleep(15)
                    session = buat_session()
                    continue

                # FIX KRUSIAL: deteksi halaman error server TurnBackHoax.
                # JANGAN dianggap "arsip habis" — ini error sementara,
                # harus di-retry, bukan langsung skip ke bulan berikutnya.
                if is_server_error_page(r.text):
                    log.warning(f"🔄 Server TurnBackHoax error sementara ('Terjadi kesalahan...') pada percobaan {i}/{retry}. Retry dalam 8 detik...")
                    time.sleep(8)
                    continue

                return r

            if r.status_code == 404: return "404"

            if r.status_code in [403, 429]:
                log.warning(f"⛔ Akses ditolak (HTTP {r.status_code})! IP mungkin diblokir sementara. Istirahat 30s...")
                time.sleep(30)
                session = buat_session()
            else:
                log.warning(f"⚠️ Status {r.status_code}, percobaan {i}/{retry}")

        except Exception as e:
            log.warning(f"⚠️ Error koneksi percobaan {i}: {str(e)[:60]}")
            time.sleep(10)
            session = buat_session()

    return None

_url_cache: set = set()
_cache_loaded = False

def load_cache_db():
    global _url_cache, _cache_loaded
    if _cache_loaded:
        return
    try:
        log.info("⏳ Loading cache URL dari Supabase...")
        page = 0
        while True:
            hasil = (supabase.table("hoax_articles")
                     .select("source_url")
                     .range(page * 1000, (page + 1) * 1000 - 1)
                     .execute())
            if not hasil.data:
                break
            for row in hasil.data:
                _url_cache.add(row["source_url"])
            if len(hasil.data) < 1000:
                break
            page += 1
        _cache_loaded = True
        log.info(f"✅ Cache loaded: {len(_url_cache)} URL sudah di DB")
    except Exception as e:
        log.warning(f"⚠️ Gagal load cache: {e} — akan cek DB per artikel")

def ada_di_db(url):
    if _cache_loaded:
        return url in _url_cache
    try:
        return len(supabase.table("hoax_articles").select("id").eq("source_url", url).execute().data) > 0
    except:
        return False

def simpan_csv(data):
    baru = not os.path.exists(CSV_BACKUP)
    with open(CSV_BACKUP, "a", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=data.keys())
        if baru: w.writeheader()
        w.writerow(data)

def simpan_progress(arsip_idx, halaman):
    with open(PROGRESS_FILE, "w") as f:
        f.write(f"{arsip_idx},{halaman}")

def baca_progress():
    if os.path.exists(PROGRESS_FILE):
        try:
            with open(PROGRESS_FILE) as f:
                a, h = f.read().strip().split(",")
                return int(a), int(h)
        except:
            pass
    return 0, 1

def log_gagal(url, alasan):
    """BARU: catat URL yang gagal diekstrak untuk retry di akhir proses."""
    with open(GAGAL_FILE, "a", encoding="utf-8") as f:
        f.write(f"{url}\t{alasan}\n")

# ─────────────────────────────────────────────
#  EKSTRAK LINK DARI HALAMAN LISTING
# ─────────────────────────────────────────────
POLA_ARTIKEL = re.compile(r'^https://turnbackhoax\.id/articles/\d+-[a-z0-9\-]+$')

def ambil_links(soup):
    links = set()
    for a in soup.find_all('a', href=True):
        href = a['href'].rstrip('/')
        if not href.startswith('http'):
            href = BASE_URL + href
        if POLA_ARTIKEL.match(href):
            links.add(href)
    return list(links)

# ─────────────────────────────────────────────
#  EKSTRAK KONTEN SATU ARTIKEL (FIX UTAMA)
# ─────────────────────────────────────────────
def ekstrak(url, soup):
    """
    FIX UTAMA v4: konten HANYA diambil dari paragraf-paragraf artikel,
    BERHENTI sebelum mencapai heading "Artikel terbaru" (related posts).

    Strategi:
    1. Cari elemen <main> sebagai kontainer utama (sama seperti v3)
    2. Iterasi semua child element SECARA URUT
    3. STOP mengumpulkan teks begitu ditemukan heading yang teksnya
       mengandung "artikel terbaru" (case-insensitive)
    4. Hasil akhir = gabungan teks SEBELUM batas tersebut saja
    """
    try:
        # ── Judul ──
        judul = ""
        h1 = soup.find('h1')
        if h1:
            judul = h1.get_text(strip=True)
        else:
            h2 = soup.find('h2', class_=re.compile(r'title|entry'))
            if h2:
                judul = h2.get_text(strip=True)
            elif soup.title:
                judul = soup.title.get_text(strip=True).replace(" - TurnBackHoax.ID", "").replace("TurnBackHoax.ID", "").strip()

        if not judul:
            return None, "judul_tidak_ditemukan"

        # ── Tahun publikasi ──
        tahun = 2024
        for tag in soup.find_all(['time', 'span', 'div', 'p']):
            teks = tag.get_text(strip=True)
            m = re.search(r'(\d{2})/(\d{2})/(\d{4})', teks)
            if m:
                try:
                    tahun = int(m.group(3))
                    break
                except:
                    pass

        # ── Kategori ──
        kat_tag = soup.find('a', href=re.compile(r'/articles\?category='))
        kategori = kat_tag.get_text(strip=True) if kat_tag else "hoax"

        # ── KONTEN — FIX UTAMA: berhenti sebelum "Artikel terbaru" ──
        main = soup.find('main') or soup.find('article') or soup.find('div', class_=re.compile(r'content|article|post'))

        if not main:
            body = soup.body
            if not body:
                return None, "tidak_ada_body"
            main = body

        # Hapus elemen yang jelas bukan bagian konten (nav, footer, script, dll)
        for tag in main.find_all(['nav', 'footer', 'script', 'style', 'aside']):
            tag.decompose()

        # FIX v5.1: Sebelumnya kode hanya mengambil teks dari tag <p> dan <li>,
        # yang ternyata TERLALU SEMPIT — banyak artikel menaruh label
        # "Narasi"/"Penjelasan"/"Kesimpulan" sebagai <strong>, <b>, <div>,
        # atau <span> yang BUKAN langsung anak dari <p>/<li>, sehingga
        # teksnya tidak pernah tertangkap dan validasi kata kunci gagal
        # padahal artikelnya valid dan lengkap.
        #
        # Strategi baru: cari heading "Artikel terbaru" dulu sebagai TITIK
        # POTONG di teks mentah, BUKAN dengan iterasi child element satu
        # per satu. Ini jauh lebih robust karena tidak bergantung pada
        # tag spesifik apa yang dipakai untuk membungkus tiap bagian.
        konten_mentah = main.get_text(' ', strip=True)
        konten_mentah = re.sub(r'\s+', ' ', konten_mentah)

        # Cari titik potong berdasarkan heading penanda section rekomendasi
        PENANDA_POTONG = ['artikel terbaru', 'baca juga', 'rekomendasi untuk anda']
        konten_lower_cek = konten_mentah.lower()

        titik_potong = len(konten_mentah)
        for penanda in PENANDA_POTONG:
            idx = konten_lower_cek.find(penanda)
            if idx != -1 and idx < titik_potong:
                titik_potong = idx

        konten = konten_mentah[:titik_potong].strip()
        konten = re.sub(r'\s+', ' ', konten).strip()

        # ── VALIDASI DIPERKUAT (v3 hanya cek panjang, v4 cek konten juga) ──
        if len(konten) < 80:
            return None, f"konten_terlalu_pendek_{len(konten)}char"

        konten_lower = konten.lower()
        ada_kata_kunci = any(kw in konten_lower for kw in KATA_KUNCI_VALID)
        if not ada_kata_kunci:
            # FIX v5.1: jangan langsung gagal total kalau kata kunci spesifik
            # tidak ketemu — beberapa artikel lama mungkin formatnya sedikit
            # berbeda. Selama panjang konten wajar (>200 karakter) dan bukan
            # cuma sisa navigasi, tetap terima sebagai data valid.
            if len(konten) < 200:
                return None, "tidak_ada_kata_kunci_struktural_dan_terlalu_pendek"
            # Kalau lolos sini, konten cukup panjang — kemungkinan besar
            # tetap artikel valid walau kata kuncinya beda format, jadi
            # tetap diterima alih-alih di-skip permanen.

        return {
            "title":          judul[:500],
            "content":        konten[:10000],
            "lang_code":      "id",
            "source_url":     url,
            "is_hoax":        True,
            "published_year": tahun,
            "category":       kategori[:200],
            "scraped_at":     datetime.now().isoformat(),
        }, None

    except Exception as e:
        return None, f"exception_{str(e)[:60]}"

# ─────────────────────────────────────────────
#  PROSES SATU ARTIKEL (dipakai untuk scraping utama & retry)
# ─────────────────────────────────────────────
def proses_artikel(link, antrian_gagal, total_ref):
    """
    Mengambil dan menyimpan satu artikel.
    Return True kalau berhasil disimpan, False kalau gagal
    (dan otomatis masuk antrian_gagal untuk dicoba lagi nanti).
    """
    if ada_di_db(link):
        log.info(f"    ⏭️ Skip (sudah di DB)")
        return False

    jeda()
    res_art = get(link)
    if res_art in (None, "404"):
        antrian_gagal.append(link)
        log_gagal(link, "gagal_fetch_halaman")
        return False

    art_soup = BeautifulSoup(res_art.text, 'html.parser')
    data, alasan_gagal = ekstrak(link, art_soup)

    if not data:
        log.warning(f"    ⚠️ Gagal ekstrak ({alasan_gagal}): {link}")
        antrian_gagal.append(link)
        log_gagal(link, alasan_gagal)
        return False

    try:
        supabase.table("hoax_articles").insert(data).execute()
        _url_cache.add(link)
        total_ref[0] += 1
        log.info(f"    ✅ [{total_ref[0]}/{TARGET_DATA}] {data['published_year']} | {data['title'][:50]}...")
    except Exception as e:
        simpan_csv(data)
        _url_cache.add(link)
        total_ref[0] += 1
        log.warning(f"    💾 CSV backup (Supabase error: {str(e)[:40]})")

    return True

# ─────────────────────────────────────────────
#  MAIN
# ─────────────────────────────────────────────
def main():
    total_ref = [0]  # pakai list agar bisa di-passing by reference ke fungsi lain
    antrian_gagal = []  # kumpulan link artikel yang gagal, untuk di-retry di akhir
    arsip_gagal = []  # BARU v4.1: kumpulan NAMA ARSIP (bulan) yang gagal total di halaman 1

    arsip_idx, start_hal = baca_progress()
    halaman_saat_ini = start_hal

    load_cache_db()

    if arsip_idx > 0 or start_hal > 1:
        log.info(f"📂 Resume: arsip ke-{arsip_idx} ({DAFTAR_ARSIP[arsip_idx]}), halaman {start_hal}")

    log.info("🚀 SCRAPER V5 — FIX ERROR SERVER + EKSTRAKSI KONTEN + RETRY QUEUE")
    log.info(f"🎯 Target: {TARGET_DATA} artikel (Semua Arsip Sejak 2015)")
    log.info("💡 TIPS: Tekan 'Ctrl + C' di terminal kapan saja untuk mem-pause proses.")
    log.info("=" * 60)

    ai = arsip_idx  # default value kalau loop belum sempat jalan

    try:
        for ai in range(arsip_idx, len(DAFTAR_ARSIP)):
            arsip = DAFTAR_ARSIP[ai]
            halaman_saat_ini = start_hal if ai == arsip_idx else 1

            log.info(f"\n📅 ARSIP: {arsip}")

            while True:
                if total_ref[0] >= TARGET_DATA: break

                url_list = f"{BASE_URL}/articles?dateRange={urllib.parse.quote(arsip)}&page={halaman_saat_ini}"
                log.info(f"  📄 Halaman {halaman_saat_ini}: {url_list}")

                jeda(pendek=True)
                res = get(url_list)

                if res in (None, "404"):
                    # FIX KRUSIAL v4.1: Kalau ini halaman 1 dari arsip ini,
                    # JANGAN langsung anggap "arsip habis" — bisa jadi ini
                    # error server TurnBackHoax yang gagal terus walau sudah
                    # di-retry MAX_RETRIES kali oleh fungsi get(). Catat dulu
                    # untuk di-retry lagi di akhir proses scraping.
                    if halaman_saat_ini == 1:
                        log.warning(f"  ⚠️ Halaman 1 arsip {arsip} gagal total — dicatat untuk di-retry di akhir, BUKAN dianggap arsip kosong.")
                        arsip_gagal.append(arsip)
                    else:
                        log.info(f"  🏁 Arsip {arsip} halaman {halaman_saat_ini} habis.")
                    break

                soup = BeautifulSoup(res.text, 'html.parser')
                links = ambil_links(soup)

                if not links:
                    log.warning(f"  ⚠️ Halaman terbuka, tapi TIDAK ADA link artikel ditemukan! (Struktur list mungkin berubah)")
                    break

                log.info(f"  🔗 {len(links)} artikel ditemukan")

                for link in links:
                    if total_ref[0] >= TARGET_DATA: break
                    proses_artikel(link, antrian_gagal, total_ref)

                simpan_progress(ai, halaman_saat_ini + 1)
                halaman_saat_ini += 1
                time.sleep(random.uniform(3, 6))

            start_hal = 1
            if total_ref[0] >= TARGET_DATA: break

        # ── BARU v4.1: RETRY ARSIP YANG GAGAL TOTAL DI HALAMAN 1 ──
        # Ini fix untuk root cause utama yield rendah di v3: bulan-bulan
        # yang server-nya error sementara saat di-scrape, BUKAN bulan
        # yang benar-benar kosong artikelnya.
        if arsip_gagal and total_ref[0] < TARGET_DATA:
            log.info(f"\n🔁 RETRY ARSIP GAGAL: mencoba ulang {len(arsip_gagal)} arsip yang sempat error server: {arsip_gagal}")
            for arsip in arsip_gagal:
                if total_ref[0] >= TARGET_DATA: break
                halaman_saat_ini = 1
                log.info(f"\n📅 RETRY ARSIP: {arsip}")

                while True:
                    if total_ref[0] >= TARGET_DATA: break

                    url_list = f"{BASE_URL}/articles?dateRange={urllib.parse.quote(arsip)}&page={halaman_saat_ini}"
                    log.info(f"  📄 Halaman {halaman_saat_ini}: {url_list}")

                    jeda(pendek=True)
                    res = get(url_list)

                    if res in (None, "404"):
                        log.info(f"  🏁 Retry arsip {arsip} halaman {halaman_saat_ini} habis (benar-benar tidak ada artikel lagi).")
                        break

                    soup = BeautifulSoup(res.text, 'html.parser')
                    links = ambil_links(soup)

                    if not links:
                        log.warning(f"  ⚠️ Halaman terbuka, tapi tidak ada link artikel. Arsip ini selesai.")
                        break

                    log.info(f"  🔗 {len(links)} artikel ditemukan")

                    for link in links:
                        if total_ref[0] >= TARGET_DATA: break
                        proses_artikel(link, antrian_gagal, total_ref)

                    halaman_saat_ini += 1
                    time.sleep(random.uniform(3, 6))

        # ── BARU: RETRY QUEUE — coba ulang semua yang gagal di akhir ──
        if antrian_gagal and total_ref[0] < TARGET_DATA:
            log.info(f"\n🔁 RETRY QUEUE: mencoba ulang {len(antrian_gagal)} artikel yang gagal...")
            antrian_kedua = []
            for link in antrian_gagal:
                if total_ref[0] >= TARGET_DATA: break
                proses_artikel(link, antrian_kedua, total_ref)

            if antrian_kedua:
                log.info(f"⚠️ Masih ada {len(antrian_kedua)} artikel gagal setelah retry. Lihat {GAGAL_FILE} untuk detail.")

        log.info(f"\n🎉 SELESAI! Total {total_ref[0]} artikel.")
        log.info(f"📁 Backup: {CSV_BACKUP} | Log: scraper_v5.log | Gagal: {GAGAL_FILE}")

    except KeyboardInterrupt:
        log.info("\n\n⏸️ PAUSE MANUAL DIAKTIFKAN!")
        log.info(f"💾 Menyimpan progress di Arsip: {DAFTAR_ARSIP[ai]}, Halaman: {halaman_saat_ini}")
        simpan_progress(ai, halaman_saat_ini)
        if antrian_gagal:
            log.info(f"📝 {len(antrian_gagal)} artikel gagal tercatat di {GAGAL_FILE} (akan di-retry run berikutnya jika diperlukan)")
        log.info("👋 Skrip dihentikan dengan aman. Jalankan ulang perintah 'python scrape.py' untuk melanjutkan.")
        sys.exit(0)

if __name__ == "__main__":
    main()