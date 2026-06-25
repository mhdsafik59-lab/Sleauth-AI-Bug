"""
=======================================================================
  IMPORT CSV BACKUP → SUPABASE
  Jalankan sekali untuk upload semua data backup_hoax.csv ke Supabase
=======================================================================
"""

import csv
import os
import time
from supabase import create_client, Client

# ─────────────────────────────────────────────
#  KONFIGURASI
# ─────────────────────────────────────────────
SUPABASE_URL = "https://jhkseqcpksnycibaereu.supabase.co"
SUPABASE_KEY = "sb_publishable_0FEDsXD3JahnzZXdMamdYQ_PGJXtxJn"
CSV_FILE     = "backup_hoax.csv"

# ─────────────────────────────────────────────
#  KONEKSI SUPABASE
# ─────────────────────────────────────────────
supabase: Client = create_client(SUPABASE_URL, SUPABASE_KEY)
print("✅ Koneksi Supabase OK")

# ─────────────────────────────────────────────
#  CEK FILE CSV
# ─────────────────────────────────────────────
if not os.path.exists(CSV_FILE):
    print(f"❌ File '{CSV_FILE}' tidak ditemukan!")
    print(f"   Pastikan file ada di folder yang sama dengan script ini.")
    exit()

# ─────────────────────────────────────────────
#  LOAD URL YANG SUDAH ADA DI DB (anti duplikat)
# ─────────────────────────────────────────────
print("⏳ Loading URL yang sudah ada di Supabase...")
url_cache = set()
page = 0
while True:
    hasil = (supabase.table("hoax_articles")
             .select("source_url")
             .range(page * 1000, (page + 1) * 1000 - 1)
             .execute())
    if not hasil.data:
        break
    for row in hasil.data:
        url_cache.add(row["source_url"])
    if len(hasil.data) < 1000:
        break
    page += 1
print(f"✅ {len(url_cache)} URL sudah ada di DB (akan di-skip)")

# ─────────────────────────────────────────────
#  BACA CSV & UPLOAD KE SUPABASE
# ─────────────────────────────────────────────
total_berhasil = 0
total_skip     = 0
total_gagal    = 0

print(f"\n📂 Membaca '{CSV_FILE}'...")

with open(CSV_FILE, "r", encoding="utf-8") as f:
    reader = csv.DictReader(f)
    rows = list(reader)

print(f"📊 Total baris di CSV: {len(rows)}")
print("🚀 Mulai upload...\n")

for i, row in enumerate(rows, 1):
    url = row.get("source_url", "").strip()

    # Skip kalau sudah ada di DB
    if url in url_cache:
        total_skip += 1
        print(f"  ⏭️ [{i}/{len(rows)}] Skip (sudah di DB): {url[:50]}")
        continue

    # Siapkan data — hanya kolom yang ada di tabel
    data = {
        "title":          str(row.get("title", ""))[:500],
        "content":        str(row.get("content", ""))[:10000],
        "lang_code":      str(row.get("lang_code", "id")),
        "source_url":     url,
        "is_hoax":        True,
        "published_year": int(row.get("published_year", 2024)) if row.get("published_year") else 2024,
    }

    # Tambah kolom opsional kalau ada di CSV
    if row.get("category"):
        data["category"] = str(row["category"])[:200]
    if row.get("scraped_at"):
        data["scraped_at"] = str(row["scraped_at"])

    # Upload ke Supabase
    try:
        supabase.table("hoax_articles").insert(data).execute()
        url_cache.add(url)
        total_berhasil += 1
        print(f"  ✅ [{i}/{len(rows)}] {data['published_year']} | {data['title'][:50]}...")
    except Exception as e:
        total_gagal += 1
        print(f"  ❌ [{i}/{len(rows)}] GAGAL: {str(e)[:60]}")

    # Jeda kecil agar tidak spam ke Supabase
    time.sleep(0.3)

# ─────────────────────────────────────────────
#  RINGKASAN
# ─────────────────────────────────────────────
print("\n" + "=" * 50)
print(f"🎉 SELESAI!")
print(f"  ✅ Berhasil diupload : {total_berhasil} data")
print(f"  ⏭️ Di-skip (duplikat): {total_skip} data")
print(f"  ❌ Gagal             : {total_gagal} data")
print(f"  📊 Total di CSV      : {len(rows)} data")
print("=" * 50)