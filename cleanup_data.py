"""
SCRIPT CLEANUP — Membersihkan data hoax_articles yang sudah ada di Supabase
TANPA perlu scraping ulang dari awal.

MASALAH YANG DIPERBAIKI:
Scraper v3 mengambil SELURUH teks dari tag <main>, termasuk section
"Artikel terbaru" di bagian bawah setiap halaman artikel. Akibatnya,
kolom 'content' di database tercemar dengan judul-judul artikel LAIN
yang tidak relevan dengan artikel aslinya.

STRATEGI PEMBERSIHAN:
Karena kita TIDAK punya lagi HTML mentahnya (cuma teks yang sudah
di-flatten), kita tidak bisa pakai cara yang sama seperti scraper v5
(deteksi heading "Artikel terbaru"). Sebagai gantinya, kita pakai
pendekatan pattern-matching pada teks:

1. Cari penanda umum "Artikel terbaru" di tengah teks (kalau masih ada
   sebagai teks polos, bukan heading HTML)
2. Cari pola berulang yang khas section rekomendasi: kategori diikuti
   tanggal (contoh: "Lowongan 15/09/2025" / "Hadiah 15/09/2025")
   yang muncul berkali-kali secara berurutan — ini ciri khas daftar
   artikel terbaru yang di-flatten jadi teks
3. Potong teks SEBELUM pola tersebut pertama kali muncul
4. Kalau tidak ditemukan pola sampah, biarkan teks apa adanya (artinya
   artikel itu sudah bersih, tidak perlu diubah)

Script ini AMAN dijalankan berkali-kali (idempotent) — kalau dijalankan
dua kali, hasil kedua tidak akan merusak data yang sudah bersih.
"""

import re
import sys
from supabase import create_client, Client

SUPABASE_URL = "https://jhkseqcpksnycibaereu.supabase.co"
SUPABASE_KEY = "sb_publishable_0FEDsXD3JahnzZXdMamdYQ_PGJXtxJn"

supabase: Client = create_client(SUPABASE_URL, SUPABASE_KEY)

# ─────────────────────────────────────────────
#  POLA DETEKSI SAMPAH
# ─────────────────────────────────────────────

# Penanda eksplisit "Artikel terbaru" yang mungkin masih tersisa sebagai teks
PENANDA_EKSPLISIT = re.compile(r'Artikel terbaru', re.IGNORECASE)

# Pola: nama kategori diikuti tanggal format DD/MM/YYYY, muncul berkali-kali.
# Ini ciri khas daftar "Artikel terbaru" yang di-flatten jadi satu baris teks.
# Contoh asli: "Lowongan 15/09/2025 Hadiah 15/09/2025 Lowongan 15/09/2025"
KATEGORI_LIST = [
    "Politik", "Hadiah", "Kesehatan", "Bencana", "Lowongan", "Bantuan",
    "Bisnis", "Tekno", "Olahraga", "Unik", "Kriminalitas", "Other",
    "Insiden", "Agama", "Personal", "Lalin", "Hiburan", "Etnis", "Uncategorized"
]
KATEGORI_PATTERN = '|'.join(KATEGORI_LIST)
POLA_KATEGORI_TANGGAL = re.compile(
    rf'\b({KATEGORI_PATTERN})\s+\d{{2}}/\d{{2}}/\d{{4}}\b'
)

def bersihkan_konten(teks: str) -> tuple[str, bool]:
    """
    Membersihkan satu teks konten dari sampah "Artikel terbaru".
    Return: (teks_bersih, apakah_ada_perubahan)
    """
    asli = teks

    # Strategi 1: kalau ada penanda eksplisit "Artikel terbaru", potong dari situ
    m = PENANDA_EKSPLISIT.search(teks)
    if m:
        teks = teks[:m.start()].strip()
        return teks, (teks != asli)

    # Strategi 2: cari kemunculan PERTAMA pola "Kategori + Tanggal".
    # Section "Artikel terbaru" biasanya berisi MINIMAL 2-3 kemunculan
    # pola ini secara berurutan (satu per kartu artikel rekomendasi).
    matches = list(POLA_KATEGORI_TANGGAL.finditer(teks))

    if len(matches) >= 2:
        # Ambil posisi kemunculan pertama sebagai titik potong.
        # Asumsi: artikel utama sendiri paling banter punya 1 kemunculan
        # pola ini (kategori+tanggal di bagian atas artikel), sisanya
        # adalah sampah dari daftar rekomendasi.
        titik_potong = matches[0].start()
        teks_dipotong = teks[:titik_potong].strip()

        # Validasi: jangan terlalu agresif memotong. Kalau hasil potongan
        # jadi terlalu pendek (<100 karakter), kemungkinan kita salah
        # deteksi — lebih aman biarkan teks asli.
        if len(teks_dipotong) >= 100:
            return teks_dipotong, (teks_dipotong != asli)

    return asli, False

# ─────────────────────────────────────────────
#  PROSES SEMUA DATA
# ─────────────────────────────────────────────

def main():
    print("⏳ Mengambil semua data dari Supabase...")

    semua_data = []
    page = 0
    while True:
        hasil = (
            supabase.table("hoax_articles")
            .select("id, title, content")
            .range(page * 1000, (page + 1) * 1000 - 1)
            .execute()
        )
        if not hasil.data:
            break
        semua_data.extend(hasil.data)
        if len(hasil.data) < 1000:
            break
        page += 1

    print(f"✅ {len(semua_data)} artikel dimuat.\n")
    print("🧹 Memulai proses pembersihan...\n")

    total_dibersihkan = 0
    total_sudah_bersih = 0
    total_error = 0

    for i, artikel in enumerate(semua_data):
        konten_asli = artikel.get("content", "") or ""
        konten_bersih, ada_perubahan = bersihkan_konten(konten_asli)

        if ada_perubahan:
            try:
                supabase.table("hoax_articles") \
                    .update({"content": konten_bersih}) \
                    .eq("id", artikel["id"]) \
                    .execute()
                total_dibersihkan += 1

                if total_dibersihkan % 50 == 0:
                    print(f"   🧹 Sudah dibersihkan: {total_dibersihkan} artikel...")

            except Exception as e:
                total_error += 1
                print(f"   ❌ Gagal update ID {artikel['id']}: {str(e)[:60]}")
        else:
            total_sudah_bersih += 1

        if (i + 1) % 500 == 0:
            print(f"⏳ Progress: {i + 1}/{len(semua_data)} artikel diperiksa...")

    print("\n" + "=" * 50)
    print("🎉 PEMBERSIHAN SELESAI!")
    print(f"   🧹 Dibersihkan (ada sampah dipotong) : {total_dibersihkan}")
    print(f"   ✅ Sudah bersih sejak awal           : {total_sudah_bersih}")
    print(f"   ❌ Gagal update                      : {total_error}")
    print(f"   📊 Total diperiksa                   : {len(semua_data)}")
    print("=" * 50)

if __name__ == "__main__":
    main()