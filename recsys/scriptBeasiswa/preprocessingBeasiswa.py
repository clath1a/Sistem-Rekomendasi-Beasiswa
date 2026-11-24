import os
import re
import csv
from urllib.parse import urlparse
import pandas as pd

try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# 1. SETUP PATH (LOCAL & GOOGLE DRIVE COMPATIBLE)
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
LOCAL_DATA_DIR = os.path.join(os.path.dirname(os.path.dirname(CURRENT_DIR)), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(os.path.dirname(CURRENT_DIR), "data")
os.makedirs(LOCAL_DATA_DIR, exist_ok=True)

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/hasil_scraping_beasiswa.csv"):
    INPUT_PATH = "/content/drive/MyDrive/Laporan TA/hasil_scraping_beasiswa.csv"
    OUTPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"
else:
    INPUT_PATH = os.path.join(LOCAL_DATA_DIR, "hasil_scraping_beasiswa.csv")
    OUTPUT_CLEAN_PATH = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_clean.csv")

if not os.path.exists(INPUT_PATH):
    # Jika hasil_scraping belum ada, gunakan data_beasiswa_clean yang sudah tersedia
    if os.path.exists(OUTPUT_CLEAN_PATH):
        INPUT_PATH = OUTPUT_CLEAN_PATH
    else:
        raise FileNotFoundError(f"File input beasiswa tidak ditemukan di: {INPUT_PATH}")

print("[+] Memulai rekonstruksi total dengan pembersihan tanda kutip...")

# 2. BACA DENGAN NORMALISASI KUTIP DAN DETEKSI TIMESTAMP FLEKSIBEL
raw_entries = []
current_entry = ""

with open(INPUT_PATH, "r", encoding="utf-8-sig", errors="ignore") as f:
    for line in f:
        # Bersihkan spasi dan tanda kutip pembungkus liar dari Excel
        line_clean = line.strip().strip('"').strip("'")
        if not line_clean:
            continue

        # Lewati baris header CSV
        if line_clean.lower().startswith("scraped_at,") or "scraped_at,domain" in line_clean.lower():
            continue

        # Deteksi awal baris data: mencari pola tanggal YYYY-MM-DD
        if re.search(r'^\d{4}[-/]\d{2}[-/]\d{2}', line_clean):
            if current_entry:
                raw_entries.append(current_entry)
            current_entry = line_clean
        else:
            # Jika baris pecahan enter, sambungkan ke detail beasiswa aktif
            current_entry += " | " + line_clean

    if current_entry:
        raw_entries.append(current_entry)

print(f"[✓] Berhasil memisahkan {len(raw_entries)} beasiswa mandiri.")

# 3. PARSING DATA DINAMIS KE STRUKTUR TABEL
parsed_data = []

for entry in raw_entries:
    # Abaikan entri yang murni teks sampah/gagal render
    if "Judul Tidak Ditemukan" in entry and len(entry) < 70:
        continue
    if "Lorem Ipsum available" in entry and len(entry) < 120:
        continue

    # Ekstrak semua URL yang ada di baris
    urls = re.findall(r'https?://[^\s,"]+', entry)
    url_val = urls[0] if urls else ""

    # Tentukan Domain Kampus secara presisi
    if url_val and "." in urlparse(url_val).netloc:
        domain_val = urlparse(url_val).netloc.replace("www.", "")
    else:
        dom_match = re.search(r'^\d{4}[-/]\d{2}[-/]\d{2}\s\d{2}:\d{2}:\d{2},([^,]+)', entry)
        domain_val = dom_match.group(1).strip() if dom_match else "external"

    # Penentuan Kategori Resmi Sesuai Bab 2 & Bab 3
    if "Beasiswa Ekonomi" in entry:
        kat_val = "Beasiswa Ekonomi"
    elif "Beasiswa Prestasi" in entry:
        kat_val = "Beasiswa Prestasi"
    else:
        teks_cek = entry.lower()
        if any(k in teks_cek for k in ['kip', 'sktm', 'kurang mampu', 'prasejahtera', 'bantuan biaya', 'ekonomi', 'dhuafa', 'ukt']):
            kat_val = "Beasiswa Ekonomi"
        else:
            kat_val = "Beasiswa Prestasi"

    # Bersihkan entri teks dari metadata untuk membentuk judul dan detail
    clean_text_entry = re.sub(r'^\d{4}[-/]\d{2}[-/]\d{2}\s\d{2}:\d{2}:\d{2},?', '', entry)
    clean_text_entry = clean_text_entry.replace(domain_val, "").replace(url_val, "")
    clean_text_entry = clean_text_entry.replace("Beasiswa Prestasi", "").replace("Beasiswa Ekonomi", "")
    clean_text_entry = re.sub(r'["\',]+', ' ', clean_text_entry).strip()

    tokens = clean_text_entry.split()
    if len(tokens) >= 5:
        judul_val = " ".join(tokens[:5])
        detail_val = " ".join(tokens[5:])
    else:
        judul_val = clean_text_entry
        detail_val = clean_text_entry

    parsed_data.append({
        'domain': domain_val,
        'judul': judul_val,
        'kategori': kat_val,
        'url': url_val,
        'detail': detail_val
    })

df = pd.DataFrame(parsed_data)

# 4. PREPROCESSING TEKS SESUAI METODOLOGI BAB 2
def clean_text(text):
    # 1. Cleaning Data / Noise Removal
    text = re.sub(r'http\S+|www\S+|https\S+', '', str(text))
    text = re.sub(r'[^a-zA-Z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()

    # 2. Case Folding
    text = text.lower()

    return text

df['text_clean'] = (df['judul'] + " " + df['detail']).apply(clean_text)
df['tokens'] = df['text_clean'].apply(lambda x: x.split())

# Filter data yang valid (panjang teks > 10 karakter)
df_clean = df[df['text_clean'].str.len() > 10].reset_index(drop=True)

# 5. SIMPAN HASIL KE GOOGLE DRIVE
os.makedirs(os.path.dirname(OUTPUT_CLEAN_PATH), exist_ok=True)
df_clean.to_csv(OUTPUT_CLEAN_PATH, index=False, encoding='utf-8-sig')

print("\n" + "="*60)
print("       HASIL REKONSTRUKSI DATASET LENGKAP (FINAL)           ")
print("="*60)
print(f"Total Beasiswa Berhasil Diselamatkan : {len(df_clean)} beasiswa")
print("\nPersebaran Kategori:")
print(df_clean['kategori'].value_counts())
print("\nPersebaran Kampus Terbanyak:")
print(df_clean['domain'].value_counts().head(20))
print(f"\n[✓] File tersimpan sempurna di: '{OUTPUT_CLEAN_PATH}'")
print("="*60)