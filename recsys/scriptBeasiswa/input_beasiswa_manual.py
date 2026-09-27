# ==============================================================================
# SCRIPT INPUT MANUAL & CRAWLER DENGAN STANDAR 2 KATEGORI RESMI TA
# ==============================================================================
import time
import os
import csv
from urllib.parse import urlparse
from datetime import datetime
from bs4 import BeautifulSoup
from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.chrome.options import Options
from webdriver_manager.chrome import ChromeDriverManager
from webdriver_manager.core.os_manager import ChromeType

try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
RECSYS_DIR = os.path.dirname(CURRENT_DIR)
LOCAL_DATA_DIR = os.path.join(os.path.dirname(RECSYS_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(RECSYS_DIR, "data")
os.makedirs(LOCAL_DATA_DIR, exist_ok=True)

if IS_COLAB:
    DRIVE_CSV_PATH = "/content/drive/MyDrive/Laporan TA/hasil_scraping_beasiswa.csv"
else:
    DRIVE_CSV_PATH = os.path.join(LOCAL_DATA_DIR, "hasil_scraping_beasiswa.csv")

# 2 Kategori Standar Resmi Dokumen TA Bab 2 & Bab 3
DAFTAR_KATEGORI = [
    "Beasiswa Prestasi",
    "Beasiswa Ekonomi"

]

def tentukan_kategori_otomatis(judul, detail):
    """Logika aturan kata kunci untuk klasifikasi 2 kelas resmi TA."""
    teks = f"{judul} {detail}".lower()

    keyword_ekonomi = [
        "kip", "kip-k", "kip kuliah", "kurang mampu", "afirmasi", "bantuan biaya",
        "dhuafa", "ekonomi", "sktm", "prasejahtera", "keringanan ukt", "subsidi",
        "sosial ekonomi", "pendapatan orang tua", "tidak mampu", "bantuan dana",
        "finansial", "baznas"
    ]

    keyword_prestasi = [
        "prestasi", "akademik", "non-akademik", "juara", "olimpiade", "lomba",
        "atlet", "olahraga", "seni", "tahfidz", "hafiz", "ipk", "nilai rapor",
        "peringkat", "unggulan", "talenta", "kompetisi", "osis", "portofolio",
        "toefl", "penalaran"
    ]

    skor_ekonomi = sum(teks.count(k) for k in keyword_ekonomi)
    skor_prestasi = sum(teks.count(k) for k in keyword_prestasi)

    if skor_ekonomi > 0 and skor_ekonomi >= skor_prestasi:
        return "Beasiswa Ekonomi"
    elif skor_prestasi > 0:
        return "Beasiswa Prestasi"
    else:
        if any(k in judul.lower() for k in ["bantuan", "peduli", "sktm", "kip"]):
            return "Beasiswa Ekonomi"
        return "Beasiswa Prestasi"

def extract_domain(url):
    return urlparse(url).netloc

def save_batch_to_drive(data_list, filepath=DRIVE_CSV_PATH):
    if not data_list:
        print("   [!] Tidak ada data untuk disimpan.")
        return

    folder_path = os.path.dirname(filepath)
    if folder_path and not os.path.exists(folder_path):
        os.makedirs(folder_path, exist_ok=True)

    file_exists = os.path.isfile(filepath)

    # Urutan kolom disamakan persis: kategori berada setelah judul
    with open(filepath, mode='a', newline='', encoding='utf-8-sig') as file:
        fieldnames = ["scraped_at", "domain", "judul", "kategori", "url", "detail"]
        writer = csv.DictWriter(file, fieldnames=fieldnames)

        if not file_exists:
            writer.writeheader()

        for row in data_list:
            writer.writerow(row)

        file.flush()
        os.fsync(file.fileno())

    print(f"\n   [✓] Sukses! TOTAL {len(data_list)} data berhasil disimpan di: '{filepath}'")

def input_manual_data():
    """Fungsi input data manual dengan pemilihan kategori resmi TA."""
    print("\n" + "="*60)
    print(" MODE INPUT DATA MANUAL (KATEGORI RESMI TA)")
    print("="*60)
    manual_items = []

    while True:
        print("\n--- Entri Data Baru --- (Ketik 'selesai' pada URL jika sudah selesai)")
        url_input = input("1. Masukkan URL Sumber: ").strip()
        if url_input.lower() == 'selesai':
            break
        if not url_input.startswith("http://") and not url_input.startswith("https://"):
            url_input = "https://" + url_input

        domain = extract_domain(url_input)
        print(f"   Domain terdeteksi: {domain}")

        judul_input = input("2. Masukkan Judul Beasiswa: ").strip()
        nama_kampus = input("3. Nama Kampus/Inisial: ").strip()
        judul_final = f"{nama_kampus} - {judul_input}" if nama_kampus else judul_input

        print("4. Masukkan Poin Detail (Ketik baris kosong/Enter jika selesai):")
        detail_list = []
        point_idx = 1
        while True:
            line = input(f"   [Poin {point_idx}]: ").strip()
            if not line:
                break
            clean_line = " ".join(line.split())
            if clean_line:
                detail_list.append(clean_line)
                point_idx += 1

        full_detail = " | ".join(detail_list) if detail_list else "Informasi detail tidak tersedia."

        # Pilihan Kategori Resmi
        print("\n5. Pilih Kategori Beasiswa:")
        print("   [1] Beasiswa Prestasi")
        print("   [2] Beasiswa Ekonomi")

        pilihan_kat = input("   Pilihan (1/2) [Default: 1]: ").strip()
        if pilihan_kat == "2":
            selected_kategori = DAFTAR_KATEGORI[1]
        else:
            selected_kategori = DAFTAR_KATEGORI[0]

        data_entry = {
            "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
            "domain": domain,
            "judul": judul_final,
            "kategori": selected_kategori,
            "url": url_input,
            "detail": full_detail
        }

        manual_items.append(data_entry)
        print(f"  [+] 1 Entri berhasil ditambahkan (Kategori: {selected_kategori}).")

        lanjut = input("\nTambah data manual lagi? (y/n): ").strip().lower()
        if lanjut == 'n':
            break

    return manual_items

if __name__ == "__main__":
    manual_results = input_manual_data()
    if manual_results:


        save_batch_to_drive(manual_results)
        print(f"\n[✓] {len(manual_results)} data manual telah berhasil ditambahkan ke CSV.")