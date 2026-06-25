"""
=======================================================================
  REST API PENDETEKSI KEMIRIPAN INFORMASI HOAKS
  Judul Skripsi : Rancang Bangun Aplikasi Web Pendeteksi Kemiripan
                  Informasi Hoaks Menggunakan Algoritma Cosine Similarity
                  Berbasis REST API
  Author        : Safic
  Versi         : 4.1 — Cache Korpus (Fix Timeout)
  Tech Stack    : FastAPI + Supabase + Sastrawi + Scikit-learn
=======================================================================

  FIX v4.1 — CACHE KORPUS:
  ─────────────────────────
  Masalah v4.0: preprocessing 1900+ artikel dilakukan SETIAP request
  → 60 detik per request → timeout di Laravel.

  Solusi: Cache hasil preprocessing korpus di memori server.
  - Request PERTAMA: preprocessing semua artikel (~60 detik, sekali saja)
  - Request BERIKUTNYA: langsung pakai cache (~5-10 detik)
  - Cache otomatis rebuild kalau ada artikel baru di database

  PROSES BERPIKIR & JUSTIFIKASI TEKNIS:
  ──────────────────────────────────────
  Kendala: Dataset besar + RAM terbatas → wajib Unigram (no N-Gram).

  [1] sublinear_tf=True  → TF logaritmik, anti-dominasi kata repetitif
  [2] max_df=0.85        → buang kata terlalu umum (lebih agresif dari 0.95)
  [3] min_df=2           → buang kata terlalu langka, hemat RAM
  [4] max_features=50000 → batasi vocabulary, KRITIS untuk mencegah OOM
  [5] token_pattern 3+   → buang token <3 huruf yang lolos stopword
  [6] norm='l2'          → normalisasi L2 agar cosine similarity adil
=======================================================================
"""

import re
import nltk
import uvicorn

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, ConfigDict
from supabase import create_client, Client
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

from Sastrawi.Stemmer.StemmerFactory import StemmerFactory
from Sastrawi.StopWordRemover.StopWordRemoverFactory import StopWordRemoverFactory
from nltk.stem import PorterStemmer

nltk.download('stopwords', quiet=True)
nltk.download('punkt',     quiet=True)

# ─────────────────────────────────────────────
#  KONFIGURASI
# ─────────────────────────────────────────────
SUPABASE_URL     = "https://jhkseqcpksnycibaereu.supabase.co"
SUPABASE_KEY     = "sb_publishable_0FEDsXD3JahnzZXdMamdYQ_PGJXtxJn"
THRESHOLD_PERSEN = 40.0
JUMLAH_HASIL     = 5
JUMLAH_TERM      = 5

# ─────────────────────────────────────────────
#  INISIALISASI FASTAPI
# ─────────────────────────────────────────────
app = FastAPI(
    title       = "API Pendeteksi Hoaks — Unigram Optimized v4.1",
    description = "Cosine Similarity + Explainable AI + Cache Korpus",
    version     = "4.1.0"
)

app.add_middleware(
    CORSMiddleware,
    allow_origins     = ["*"],
    allow_credentials = True,
    allow_methods     = ["*"],
    allow_headers     = ["*"],
)

# ─────────────────────────────────────────────
#  KONEKSI SUPABASE
# ─────────────────────────────────────────────
try:
    supabase: Client = create_client(SUPABASE_URL, SUPABASE_KEY)
    print("✅ Koneksi Supabase berhasil")
except Exception as e:
    print(f"❌ Gagal koneksi Supabase: {e}")
    raise

# ─────────────────────────────────────────────
#  INISIALISASI NLP
# ─────────────────────────────────────────────
id_stemmer          = StemmerFactory().create_stemmer()
id_stopword_remover = StopWordRemoverFactory().create_stop_word_remover()
en_stemmer          = PorterStemmer()

print("✅ Tools NLP (Sastrawi) siap")

# ─────────────────────────────────────────────
#  PIPELINE PREPROCESSING
# ─────────────────────────────────────────────

def bersihkan_teks(teks: str) -> str:
    """TAHAP 1 — Case Folding & Cleansing"""
    teks = teks.lower()
    teks = re.sub(r'http\S+|www\S+', '', teks)
    teks = re.sub(r'[^a-zA-Z\s]', ' ', teks)
    teks = re.sub(r'\s+', ' ', teks).strip()
    return teks

def hapus_stopword(teks: str) -> str:
    """TAHAP 2 — Stopword Removal Bahasa Indonesia (Sastrawi)"""
    return id_stopword_remover.remove(teks)

def stemming(teks: str) -> str:
    """TAHAP 3 — Stemming Bahasa Indonesia (Sastrawi)"""
    return id_stemmer.stem(teks)

def preprocessing(teks: str) -> str:
    """PIPELINE LENGKAP: Cleansing → Stopword Removal → Stemming"""
    teks = bersihkan_teks(teks)
    teks = hapus_stopword(teks)
    teks = stemming(teks)
    return teks

# ─────────────────────────────────────────────
#  FUNGSI AMBIL DATA DARI SUPABASE
# ─────────────────────────────────────────────

def ambil_data_hoaks() -> list:
    """Ambil semua artikel hoaks dari Supabase dengan pagination 1000/query."""
    semua_data = []
    page = 0
    try:
        while True:
            hasil = (
                supabase.table("hoax_articles")
                .select("id, title, content, source_url")
                .range(page * 1000, (page + 1) * 1000 - 1)
                .execute()
            )
            if not hasil.data:
                break
            semua_data.extend(hasil.data)
            if len(hasil.data) < 1000:
                break
            page += 1
        print(f"✅ {len(semua_data)} artikel dimuat dari Supabase")
        return semua_data
    except Exception as e:
        print(f"❌ Gagal ambil data: {e}")
        raise HTTPException(status_code=500, detail=f"Gagal mengambil data: {str(e)}")

# ─────────────────────────────────────────────
#  CACHE KORPUS — FIX UTAMA v4.1
# ─────────────────────────────────────────────
# Menyimpan hasil preprocessing di memori server.
# Preprocessing 1900+ artikel hanya dilakukan SEKALI,
# lalu disimpan di variabel global ini.
# ─────────────────────────────────────────────

_cache_data_hoaks  : list       = []   # data mentah dari Supabase
_cache_korpus      : list[str]  = []   # hasil preprocessing korpus
_cache_jumlah      : int        = 0    # jumlah artikel saat cache dibuat

def ambil_korpus_cache() -> tuple[list, list[str]]:
    """
    Mengambil data hoaks dan korpus preprocessing dari cache.

    Logika cache:
    - Pertama kali / jumlah artikel berubah → fetch Supabase + preprocessing ulang
    - Selanjutnya → langsung return cache (sangat cepat)

    Return: (data_hoaks, korpus_bersih)
    """
    global _cache_data_hoaks, _cache_korpus, _cache_jumlah

    # Cek jumlah artikel saat ini di Supabase (query ringan)
    try:
        cek = supabase.table("hoax_articles").select("id", count="exact").execute()
        jumlah_sekarang = cek.count if cek.count else 0
    except:
        jumlah_sekarang = _cache_jumlah  # kalau gagal cek, pakai cache lama

    # Kalau jumlah sama dan cache sudah ada → langsung return
    if jumlah_sekarang == _cache_jumlah and _cache_korpus:
        print(f"⚡ Cache hit: {len(_cache_korpus)} artikel dari memori")
        return _cache_data_hoaks, _cache_korpus

    # Kalau berbeda → rebuild cache
    print(f"🔄 Membangun cache untuk {jumlah_sekarang} artikel...")
    data_hoaks = ambil_data_hoaks()

    korpus = []
    for i, artikel in enumerate(data_hoaks):
        gabung = f"{artikel.get('title', '')} {artikel.get('content', '')}"
        korpus.append(preprocessing(gabung))
        # Log progress setiap 500 artikel
        if (i + 1) % 500 == 0:
            print(f"   ⏳ Preprocessing: {i + 1}/{len(data_hoaks)} artikel...")

    # Simpan ke cache global
    _cache_data_hoaks = data_hoaks
    _cache_korpus     = korpus
    _cache_jumlah     = jumlah_sekarang

    print(f"✅ Cache siap: {len(korpus)} artikel terpreprocessing")
    return _cache_data_hoaks, _cache_korpus

# ─────────────────────────────────────────────
#  EXPLAINABLE AI — EKSTRAK TERM MANIPULATIF
# ─────────────────────────────────────────────

def ekstrak_term_manipulatif(
    teks_input_asli : str,
    vectorizer      : TfidfVectorizer,
    vektor_input,
    jumlah          : int = JUMLAH_TERM
) -> list[str]:
    """
    Mengekstrak top-N kata dari teks input yang memiliki bobot
    TF-IDF tertinggi sebagai bukti nalar Explainable AI.

    Langkah:
    1. Ambil vocabulary (feature names) dari TF-IDF vectorizer
    2. Ambil bobot vektor input untuk setiap kata
    3. Urutkan dari bobot tertinggi
    4. Petakan kembali ke kata asli di teks input (sebelum stemming)
    """
    fitur = vectorizer.get_feature_names_out()
    bobot = vektor_input.toarray()[0]

    pasangan = [(fitur[i], float(bobot[i])) for i in range(len(fitur)) if bobot[i] > 0]
    pasangan.sort(key=lambda x: x[1], reverse=True)

    kandidat_stem = [k for k, _ in pasangan[:jumlah * 3]]
    kata_asli = re.findall(r'\b[a-zA-Z]{3,}\b', teks_input_asli.lower())

    hasil = []
    for stem in kandidat_stem:
        if len(hasil) >= jumlah:
            break
        cocok = [k for k in kata_asli if k.startswith(stem[:5]) or stem in k]
        if cocok:
            terpilih = max(set(cocok), key=len)
            if terpilih not in hasil:
                hasil.append(terpilih)
        elif len(stem) >= 4 and stem not in hasil:
            hasil.append(stem)

    return hasil[:jumlah]

# ─────────────────────────────────────────────
#  AUTO-DEBUNKING — PESAN BANTAHAN OTOMATIS
# ─────────────────────────────────────────────

def generate_pesan_bantahan(
    kemiripan   : float,
    status      : str,
    artikel_top : dict | None,
    term_list   : list[str]
) -> str:
    """
    Membuat teks bantahan otomatis siap sebar di media sosial.
    Hanya dibuat jika status == TERDETEKSI HOAKS.
    """
    if status != "TERDETEKSI HOAKS":
        return ""

    judul_raw    = artikel_top.get("title", "") if artikel_top else ""
    judul_bersih = re.sub(r'^\[.*?\]\s*', '', judul_raw).strip()
    url_ref      = artikel_top.get("source_url", "") if artikel_top else ""

    if kemiripan >= 75:
        diksi_kepastian = "hampir dipastikan"
        diksi_himbauan  = "Tolong jangan disebarkan kembali."
    elif kemiripan >= 50:
        diksi_kepastian = "sangat berpotensi"
        diksi_himbauan  = "Harap bijak sebelum menyebarluaskan."
    else:
        diksi_kepastian = "berpotensi"
        diksi_himbauan  = "Selalu cek fakta sebelum berbagi."

    if term_list:
        term_str     = ", ".join([f'"{t}"' for t in term_list[:3]])
        kalimat_term = f"Penggunaan kata-kata seperti {term_str} merupakan pola umum narasi hoaks."
    else:
        kalimat_term = "Pola narasi teks ini cocok dengan pola hoaks yang terdokumentasi."

    pesan = (
        f"⚠️ *KLARIFIKASI — INFORMASI TIDAK AKURAT*\n\n"
        f"Informasi yang beredar ini {diksi_kepastian} merupakan *hoaks* "
        f"berdasarkan sistem pendeteksi otomatis dengan tingkat kemiripan "
        f"{kemiripan:.1f}% terhadap database MAFINDO.\n\n"
        f"{kalimat_term}\n\n"
    )

    if judul_bersih:
        pesan += f"📋 *Fakta dari MAFINDO:*\n{judul_bersih}\n\n"
    if url_ref:
        pesan += f"🔗 *Sumber verifikasi:*\n{url_ref}\n\n"

    pesan += (
        f"✅ Cek fakta di *turnbackhoax.id* sebelum menyebarkan informasi. "
        f"{diksi_himbauan}"
    )
    return pesan

# ─────────────────────────────────────────────
#  MODEL PYDANTIC
# ─────────────────────────────────────────────

class InputDeteksi(BaseModel):
    model_config = ConfigDict(
        json_schema_extra={
            "example": {
                "teks_input": "Pemerintah bagikan bantuan sosial Rp50 juta, daftar sekarang sebelum kuota habis"
            }
        }
    )
    teks_input: str

class ReferensiArtikel(BaseModel):
    judul     : str
    url       : str
    kemiripan : float

class ResponseDeteksi(BaseModel):
    teks_asli                  : str
    teks_setelah_preprocessing : str
    kemiripan_tertinggi        : float
    status                     : str
    keterangan                 : str
    term_manipulatif           : list[str]
    pesan_bantahan             : str
    referensi                  : list[ReferensiArtikel]

# ─────────────────────────────────────────────
#  ENDPOINT UTAMA: POST /api/v1/deteksi
# ─────────────────────────────────────────────

@app.post("/api/v1/deteksi", response_model=ResponseDeteksi)
async def deteksi_hoaks(payload: InputDeteksi):
    """
    ENDPOINT UTAMA — Deteksi Kemiripan Hoaks v4.1

    Alur Proses:
    1.  Validasi teks input
    2.  Preprocessing teks input (Cleansing → Stopword → Stemming)
    3.  Ambil data hoaks + korpus dari CACHE (bukan preprocessing ulang!)
    4.  TF-IDF Vectorization dengan parameter RAM-safe
    5.  Cosine Similarity input vs semua artikel
    6.  Tentukan status (threshold 40%)
    7.  Ekstrak term_manipulatif (Explainable AI)
    8.  Generate pesan_bantahan otomatis
    9.  Return response lengkap
    """

    # ── 1. VALIDASI ──
    teks_input = payload.teks_input.strip()
    if len(teks_input) < 10:
        raise HTTPException(status_code=400, detail="Teks minimal 10 karakter.")

    # ── 2. PREPROCESSING INPUT ──
    teks_bersih = preprocessing(teks_input)
    if not teks_bersih.strip():
        raise HTTPException(status_code=400, detail="Teks tidak valid setelah preprocessing.")

    # ── 3. AMBIL DATA + KORPUS DARI CACHE ──
    # Ini adalah fix utama v4.1 — tidak preprocessing ulang setiap request
    data_hoaks, korpus_bersih = ambil_korpus_cache()
    if not data_hoaks:
        raise HTTPException(status_code=404, detail="Database hoaks kosong.")

    # ── 4. TF-IDF VECTORIZATION ──
    # Parameter dioptimasi untuk Unigram + RAM-safe:
    # - sublinear_tf=True   : TF logaritmik, anti-repetisi kata provokatif
    # - max_df=0.85         : buang kata di >85% dokumen (lebih agresif)
    # - min_df=2            : buang kata hanya di 1 dokumen (hemat RAM)
    # - max_features=50000  : batasi vocabulary, cegah OOM
    # - token_pattern 3+    : buang token <3 huruf
    # - norm='l2'           : normalisasi L2 untuk cosine similarity adil
    semua_teks = [teks_bersih] + korpus_bersih
    vectorizer = TfidfVectorizer(
        analyzer      = 'word',
        token_pattern = r'(?u)\b[a-zA-Z]{3,}\b',
        sublinear_tf  = True,
        max_df        = 0.85,
        min_df        = 2,
        max_features  = 50000,
        norm          = 'l2'
    )
    matriks_tfidf = vectorizer.fit_transform(semua_teks)

    # ── 5. COSINE SIMILARITY ──
    vektor_input   = matriks_tfidf[0]
    vektor_artikel = matriks_tfidf[1:]
    skor_raw       = cosine_similarity(vektor_input, vektor_artikel)[0]

    # ── 6. URUTKAN & TENTUKAN STATUS ──
    hasil_similarity = [
        (float(skor_raw[i]) * 100, data_hoaks[i])
        for i in range(len(data_hoaks))
    ]
    hasil_similarity.sort(key=lambda x: x[0], reverse=True)
    kemiripan_tertinggi = hasil_similarity[0][0] if hasil_similarity else 0.0

    if kemiripan_tertinggi >= THRESHOLD_PERSEN:
        status     = "TERDETEKSI HOAKS"
        keterangan = (
            f"Teks ini memiliki kemiripan {kemiripan_tertinggi:.2f}% dengan "
            f"informasi hoaks terverifikasi dalam database MAFINDO. "
            f"Harap verifikasi ke sumber terpercaya sebelum menyebarkan."
        )
    else:
        status     = "TIDAK TERDETEKSI HOAKS"
        keterangan = (
            f"Teks ini hanya memiliki kemiripan {kemiripan_tertinggi:.2f}% "
            f"dengan database hoaks. Namun tetap bijak dalam menyebarkan informasi."
        )

    # ── 7. EKSTRAK TERM MANIPULATIF ──
    term_manipulatif = ekstrak_term_manipulatif(
        teks_input_asli = teks_input,
        vectorizer      = vectorizer,
        vektor_input    = vektor_input,
        jumlah          = JUMLAH_TERM
    )

    # ── 8. GENERATE PESAN BANTAHAN ──
    artikel_top    = hasil_similarity[0][1] if hasil_similarity else None
    pesan_bantahan = generate_pesan_bantahan(
        kemiripan   = kemiripan_tertinggi,
        status      = status,
        artikel_top = artikel_top,
        term_list   = term_manipulatif
    )

    # ── 9. SUSUN REFERENSI ──
    referensi = [
        ReferensiArtikel(
            judul     = art["title"],
            url       = art.get("source_url", ""),
            kemiripan = round(skor, 2)
        )
        for skor, art in hasil_similarity[:JUMLAH_HASIL]
        if skor > 0
    ]

    return ResponseDeteksi(
        teks_asli                  = teks_input,
        teks_setelah_preprocessing = teks_bersih,
        kemiripan_tertinggi        = round(kemiripan_tertinggi, 2),
        status                     = status,
        keterangan                 = keterangan,
        term_manipulatif           = term_manipulatif,
        pesan_bantahan             = pesan_bantahan,
        referensi                  = referensi
    )

# ─────────────────────────────────────────────
#  ENDPOINT TAMBAHAN
# ─────────────────────────────────────────────

@app.get("/")
async def root():
    return {
        "status"  : "✅ API Berjalan",
        "versi"   : "4.1.0 — Cache Korpus",
        "endpoint": "POST /api/v1/deteksi",
        "cache"   : f"{_cache_jumlah} artikel di memori"
    }

@app.get("/api/v1/statistik")
async def statistik():
    try:
        hasil = supabase.table("hoax_articles").select("id", count="exact").execute()
        total = hasil.count if hasil.count else len(hasil.data)
        per_tahun = {}
        for tahun in range(2020, 2026):
            res = (supabase.table("hoax_articles")
                   .select("id", count="exact")
                   .eq("published_year", tahun)
                   .execute())
            per_tahun[str(tahun)] = res.count if res.count else 0
        return {
            "total_artikel" : total,
            "per_tahun"     : per_tahun,
            "threshold"     : f"{THRESHOLD_PERSEN}%",
            "cache_aktif"   : _cache_jumlah > 0,
            "cache_jumlah"  : _cache_jumlah,
            "status"        : "OK"
        }
    except Exception as e:
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/api/v1/cache/reset")
async def reset_cache():
    """Endpoint untuk force rebuild cache (berguna setelah scraping data baru)."""
    global _cache_data_hoaks, _cache_korpus, _cache_jumlah
    _cache_data_hoaks = []
    _cache_korpus     = []
    _cache_jumlah     = 0
    return {"status": "✅ Cache direset. Akan dibangun ulang pada request berikutnya."}

if __name__ == "__main__":
    uvicorn.run("main:app", host="0.0.0.0", port=8000, reload=True)