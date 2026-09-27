# ==============================================================================
# SCRIPT CRAWLER BEASISWA OTOMATIS + AUTO-LABELING (PRESTASI & EKONOMI)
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

# Validasi / Import KAMPUS_CONFIG
if 'KAMPUS_CONFIG' not in globals():
    try:
        from domainBeasiswa import KAMPUS_CONFIG
    except ImportError:
        try:
            from scriptBeasiswa.domainBeasiswa import KAMPUS_CONFIG
        except ImportError:
            raise NameError("Harap jalankan konfigurasi domain kampus (domainBeasiswa.py) terlebih dahulu!")

def tentukan_kategori_otomatis(judul, detail):
    """
    Menentukan kategori sesuai 2 kelas resmi dokumen TA Bab 2 & Bab 3:
    - Beasiswa Ekonomi (Kelas Negatif)
    - Beasiswa Prestasi (Kelas Positif)
    """
    teks = f"{judul} {detail}".lower()

    # Kata kunci penanda Beasiswa Ekonomi / Bantuan Finansial
    keyword_ekonomi = [
        "kip", "kip-k", "kip kuliah", "kurang mampu", "afirmasi", "bantuan biaya",
        "dhuafa", "ekonomi", "sktm", "prasejahtera", "keringanan ukt", "subsidi",
        "sosial ekonomi", "pendapatan orang tua", "tidak mampu", "bantuan dana",
        "finansial", "baznas"
    ]

    # Kata kunci penanda Beasiswa Prestasi
    keyword_prestasi = [
        "prestasi", "akademik", "non-akademik", "juara", "olimpiade", "lomba",
        "atlet", "olahraga", "seni", "tahfidz", "hafiz", "ipk", "nilai rapor",
        "peringkat", "unggulan", "talenta", "kompetisi", "osis", "portofolio",
        "toefl", "penalaran"
    ]

    skor_ekonomi = sum(teks.count(k) for k in keyword_ekonomi)
    skor_prestasi = sum(teks.count(k) for k in keyword_prestasi)

    # Logika klasifikasi berbasis frekuensi kemunculan kata kunci
    if skor_ekonomi > 0 and skor_ekonomi >= skor_prestasi:
        return "Beasiswa Ekonomi"
    elif skor_prestasi > 0:
        return "Beasiswa Prestasi"
    else:
        # Jika tidak ditemukan kata kunci spesifik, lakukan pengecekan pada judul
        if any(k in judul.lower() for k in ["bantuan", "peduli", "sktm", "kip"]):
            return "Beasiswa Ekonomi"
        return "Beasiswa Prestasi"

def setup_browser():
    chrome_options = Options()
    chrome_options.add_argument("--headless=new")
    chrome_options.add_argument("--no-sandbox")
    chrome_options.add_argument("--disable-dev-shm-usage")
    chrome_options.add_argument("--disable-gpu")
    chrome_options.add_argument("--window-size=1920,1080")
    chrome_options.add_argument("user-agent=Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36")

    driver_path = ChromeDriverManager(chrome_type=ChromeType.GOOGLE).install()
    return webdriver.Chrome(service=Service(driver_path), options=chrome_options)

def extract_domain(url):
    return urlparse(url).netloc

def parse_html_by_strategy(soup, domain, url):
    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: UDINUS (Split per Divi Toggle / Accordion Beasiswa)
    # --------------------------------------------------------------------------
    if domain == "pmb.dinus.ac.id":
        items = []
        toggle_items = soup.find_all('div', class_=lambda c: c and 'et_pb_toggle' in c)
        for toggle in toggle_items:
            title_el = toggle.find('h5', class_='et_pb_toggle_title')
            title = title_el.get_text(strip=True) if title_el else "Beasiswa UDINUS"
            content_div = toggle.find('div', class_='et_pb_toggle_content')
            detail_text = []
            if content_div:
                elements = content_div.find_all(['p', 'span', 'li', 'strong', 'td', 'div'])
                for el in elements:
                    text = " ".join(el.get_text().split())
                    if text and len(text) > 3 and text not in detail_text:
                        detail_text.append(text)
            if detail_text:
                items.append({
                    "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                    "domain": domain,
                    "judul": f"UDINUS - {title}",
                    "url": url,
                    "detail": " | ".join(detail_text)
                })
        if items:
            return items

    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: UNIVERSITAS BOROBUDUR (Split List Item)
    # --------------------------------------------------------------------------
    if domain == "borobudur.ac.id":
        items = []
        text_wrap = soup.find('div', class_='tb_text_wrap') or soup
        for li in text_wrap.find_all('li'):
            title_tag = li.find(['strong', 'b']) or li.find('span', style=lambda s: s and 'bold' in s)
            if title_tag:
                title = title_tag.get_text(strip=True)
                full_text = " ".join(li.get_text().split())
                if len(full_text) > 15:
                    items.append({
                        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                        "domain": domain,
                        "judul": f"Universitas Borobudur - {title}",
                        "url": url,
                        "detail": full_text
                    })
        if items:
            return items

    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: UNIVERSITAS PELITA HARAPAN (Split Accordion)
    # --------------------------------------------------------------------------
    if domain == "uph.edu":
        items = []
        for acc in soup.find_all('div', class_=lambda c: c and 'uph-accordion__item' in c):
            title_el = acc.find('h3', class_='uph-accordion__ttl')
            title = title_el.get_text(strip=True) if title_el else "Beasiswa UPH"
            content_div = acc.find('div', class_='uph-accordion__content')
            detail_text = []
            if content_div:
                for el in content_div.find_all(['p', 'span', 'li', 'td']):
                    text = " ".join(el.get_text().split())
                    if text and len(text) > 3 and text not in detail_text:
                        detail_text.append(text)
            if detail_text:
                items.append({
                    "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                    "domain": domain,
                    "judul": f"UPH - {title}",
                    "url": url,
                    "detail": " | ".join(detail_text)
                })
        if items:
            return items

    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: UPS TEGAL (Modal Jalur Prestasi)
    # --------------------------------------------------------------------------
    if domain == "pmb.upstegal.ac.id":
        modal_prestasi = soup.find('div', id='jalur3')
        if modal_prestasi:
            title_el = modal_prestasi.find('h5', class_='modal-title')
            title = title_el.get_text(strip=True) if title_el else "Informasi JALUR PRESTASI"
            modal_body = modal_prestasi.find('div', class_='modal-body')
            detail_text = []
            if modal_body:
                for el in modal_body.find_all(['p', 'span', 'li', 'strong', 'h6']):
                    text = " ".join(el.get_text().split())
                    if text and len(text) > 3 and text not in detail_text:
                        detail_text.append(text)
            return [{
                "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                "domain": domain,
                "judul": f"UPS Tegal - {title}",
                "url": url,
                "detail": " | ".join(detail_text)
            }]

    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: UNIVERSITAS NUSA PUTRA (Split Accordion)
    # --------------------------------------------------------------------------
    if domain == "admission.nusaputra.ac.id":
        items = []
        for acc in soup.find_all('details', class_='e-n-accordion-item'):
            title_el = acc.find('div', class_='e-n-accordion-item-title-text')
            title = title_el.get_text(strip=True) if title_el else "Beasiswa Nusa Putra"
            content_region = acc.find('div', {'role': 'region'}) or acc
            detail_text = []
            for el in content_region.find_all(['p', 'span', 'li', 'td', 'th']):
                text = " ".join(el.get_text().split())
                if text and len(text) > 3 and text not in detail_text:
                    detail_text.append(text)
            if detail_text:
                items.append({
                    "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                    "domain": domain,
                    "judul": f"Nusa Putra - {title}",
                    "url": url,
                    "detail": " | ".join(detail_text)
                })
        if items:
            return items

    # --------------------------------------------------------------------------
    # PENANGANAN KHUSUS: ATMA JAYA YOGYAKARTA (Split Mode)
    # --------------------------------------------------------------------------
    if domain == "pmb.uajy.ac.id":
        items = []
        for li in soup.find_all('li'):
            strong_tag = li.find('strong')
            if strong_tag:
                title = strong_tag.get_text(strip=True)
                full_text = " ".join(li.get_text().split())
                if len(full_text) > 20:
                    items.append({
                        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
                        "domain": domain,
                        "judul": f"Beasiswa UAJY - {title}",
                        "url": url,
                        "detail": full_text
                    })
        if items:
            return items

    # --------------------------------------------------------------------------
    # PENANGANAN DOMAIN LAINNYA (Single Beasiswa per Page / Fallback)
    # --------------------------------------------------------------------------
    if domain in KAMPUS_CONFIG:
        config = KAMPUS_CONFIG[domain]
        title_el = soup.find(config["title_tag"], class_=config["title_class"]) if config["title_class"] else soup.find(config["title_tag"])
        title = title_el.get_text(strip=True) if title_el else "Judul Tidak Ditemukan"
        content_box = soup.find(config["content_tag"], class_=config["content_class"]) if config["content_class"] else soup.find(config["content_tag"])
    else:
        title_el = soup.find(['h1', 'h2', 'h3', 'h4'])
        title = title_el.get_text(strip=True) if title_el else "Judul Tidak Ditemukan"
        content_box = soup.body

    detail_text = []
    if content_box:
        elements = content_box.find_all(['p', 'span', 'li', 'div', 'td'])
        for el in elements:
            text = " ".join(el.get_text().split())
            if text and len(text) > 5 and text not in detail_text:
                detail_text.append(text)

    return [{
        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "domain": domain,
        "judul": title,
        "url": url,
        "detail": " | ".join(detail_text)
    }]

def scrape_single_url(driver, url):
    try:
        print(f"\n Mengakses: {url}")
        driver.get(url)
        time.sleep(3)

        soup = BeautifulSoup(driver.page_source, 'html.parser')
        domain = extract_domain(url)
        results = parse_html_by_strategy(soup, domain, url)

        # Sematkan pelabelan kategori otomatis pada setiap entri yang berhasil diekstrak
        for item in results:
            item['kategori'] = tentukan_kategori_otomatis(item['judul'], item['detail'])

        return results
    except Exception as e:
        print(f"   [-] Gagal scraping {url}. Error: {e}")
        return []

def save_batch_to_drive(data_list, filepath=DRIVE_CSV_PATH):
    if not data_list:
        print("   [!] Tidak ada data untuk disimpan.")
        return

    folder_path = os.path.dirname(filepath)
    if folder_path and not os.path.exists(folder_path):
        os.makedirs(folder_path, exist_ok=True)

    file_exists = os.path.isfile(filepath)

    # Tambahkan 'kategori' ke dalam fieldnames CSV sesuai standar ERD Bab 3
    with open(filepath, mode='a', newline='', encoding='utf-8-sig') as file:
        fieldnames = ["scraped_at", "domain", "judul", "url", "detail", "kategori"]
        writer = csv.DictWriter(file, fieldnames=fieldnames)

        if not file_exists:
            writer.writeheader()

        for row in data_list:
            writer.writerow(row)

        file.flush()
        os.fsync(file.fileno())

    print(f"\n   [✓] Sukses! TOTAL {len(data_list)} data berhasil disimpan di: '{filepath}'")

def get_urls_from_user():
    print("="*60)
    print(" CRAWLER BEASISWA AUTO-SAVE TO GOOGLE DRIVE")
    print(f" Domain Terkonfigurasi: {len(KAMPUS_CONFIG)} kampus")
    print("="*60)

    urls = []
    while True:
        user_input = input("\nMasukkan URL (atau 'selesai'): ").strip()
        if user_input.lower() == 'selesai':
            break
        elif not user_input:
            continue

        input_list = [u.strip() for u in user_input.split(',') if u.strip()]
        for u in input_list:
            if u.startswith("http://") or u.startswith("https://"):
                urls.append(u)
                print(f"   + Berhasil ditambahkan: {u}")
            else:
                print(f"   [!] URL diabaikan: {u}")

    return urls

if __name__ == "__main__":
    urls_to_scrape = get_urls_from_user()

    if urls_to_scrape:
        print(f"\n Menyiapkan browser untuk {len(urls_to_scrape)} URL...")
        driver = setup_browser()
        scraped_results = []

        try:
            for index, target_url in enumerate(urls_to_scrape, 1):
                print(f"\n--- Memproses [{index}/{len(urls_to_scrape)}] ---")
                data_list = scrape_single_url(driver, target_url)

                if data_list:
                    scraped_results.extend(data_list)
                    for d in data_list:
                        print(f"   [+] '{d['judul'][:40]}...' -> Kategori: {d['kategori']}")
        finally:
            driver.quit()

        save_batch_to_drive(scraped_results)

        print("\n" + "="*60)
        print(" Scraping Selesai! Cek file CSV di Google Drive Anda.")
        print("="*60)