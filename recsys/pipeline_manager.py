# ==============================================================================
# PIPELINE MANAGER: CRAWLING, PREPROCESSING, EMBEDDING & RETRAINING INDOBERT
# Sesuai Alur Metodologi Skripsi / Tugas Akhir Beasiswa
# ==============================================================================

import os
import re
import sys
import csv
import json
import time
import argparse
import warnings
from datetime import datetime
from urllib.parse import urlparse

# Pastikan variabel lingkungan Windows USERNAME dan USER selalu terdefinisi
# Mencegah getpass.getuser() memanggil `import pwd` yang tidak ada di Windows
if "USERNAME" not in os.environ:
    os.environ["USERNAME"] = os.environ.get("USER") or "admin"
if "USER" not in os.environ:
    os.environ["USER"] = os.environ["USERNAME"]
if "LOGNAME" not in os.environ:
    os.environ["LOGNAME"] = os.environ["USERNAME"]

# Nonaktifkan warning symlink HuggingFace dan tokenizer parallelism pada Windows
os.environ["HF_HUB_DISABLE_SYMLINKS_WARNING"] = "1"
os.environ["TOKENIZERS_PARALLELISM"] = "false"
os.environ["TORCH_COMPILE_DISABLE"] = "1"
os.environ["TORCHINDUCTOR_FX_GRAPH_CACHE"] = "0"
os.environ["TORCHINDUCTOR_AUTOTUNE_LOCAL_CACHE"] = "0"
warnings.filterwarnings("ignore")

# Direktori Utama
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
PROJECT_ROOT = os.path.dirname(CURRENT_DIR)
DATA_DIR = os.path.join(PROJECT_ROOT, "web", "database", "data")
if not os.path.exists(DATA_DIR):
    DATA_DIR = os.path.join(CURRENT_DIR, "data")
os.makedirs(DATA_DIR, exist_ok=True)

# Tentukan direktori cache PyTorch Inductor eksplisit agar tidak memanggil getpass.getuser()
torch_cache_dir = os.path.join(DATA_DIR, "torch_cache")
os.makedirs(torch_cache_dir, exist_ok=True)
os.environ["TORCHINDUCTOR_CACHE_DIR"] = torch_cache_dir
os.environ["TORCH_EXTENSIONS_DIR"] = torch_cache_dir

MODEL_DIR = os.path.join(CURRENT_DIR, "models", "best_indobert_scholarship")
CSV_CLEAN_PATH = os.path.join(DATA_DIR, "data_beasiswa_clean.csv")
CSV_SCRAPED_PATH = os.path.join(DATA_DIR, "hasil_scraping_beasiswa.csv")
CSV_EMBEDDED_PATH = os.path.join(DATA_DIR, "data_beasiswa_indobert_embedded.csv")
NPY_MATRIX_PATH = os.path.join(DATA_DIR, "matriks_vektor_beasiswa.npy")

# Import KAMPUS_CONFIG dan helper dinamis dari domainBeasiswa.py
sys.path.append(os.path.join(CURRENT_DIR, "scriptBeasiswa"))
try:
    from domainBeasiswa import KAMPUS_CONFIG, get_all_kampus_config, save_custom_domain, delete_custom_domain
except ImportError:
    KAMPUS_CONFIG = {}
    def get_all_kampus_config():
        return KAMPUS_CONFIG
    def save_custom_domain(d):
        return d
    def delete_custom_domain(d):
        return False

def _parse_cli_payload():
    """Helper membaca payload --json atau base64 untuk fast-path tanpa PyTorch"""
    for i, arg in enumerate(sys.argv):
        if arg == "--json" and i + 1 < len(sys.argv):
            val = sys.argv[i + 1].strip()
            if not val.startswith("{"):
                try:
                    import base64
                    val = base64.b64decode(val).decode("utf-8")
                except Exception:
                    pass
            try:
                return json.loads(val)
            except Exception:
                return {}
    return {}

def test_selector_fast(payload: dict) -> dict:
    """Menguji selector scraping pada URL target secara cepat tanpa memuat PyTorch"""
    import requests
    from bs4 import BeautifulSoup
    from urllib.parse import urlparse

    url = payload.get("url", "").strip()
    if not url:
        return {"status": "error", "message": "URL target wajib diisi untuk pengujian selektor."}
    if not url.startswith("http://") and not url.startswith("https://"):
        url = "https://" + url

    title_tag = (payload.get("title_tag") or "h1").strip().lower()
    title_class = (payload.get("title_class") or "").strip()
    content_tag = (payload.get("content_tag") or "div").strip().lower()
    content_class = (payload.get("content_class") or "").strip()

    headers = {
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
        "Accept-Language": "id,en-US;q=0.9,en;q=0.8",
    }

    try:
        resp = requests.get(url, headers=headers, timeout=12)
        http_code = resp.status_code
        html = resp.text
    except Exception as e:
        return {"status": "error", "message": f"Gagal menghubungi URL: {str(e)}"}

    soup = BeautifulSoup(html, "html.parser")
    for tag in soup(["script", "style", "nav", "footer", "header", "noscript"]):
        tag.decompose()

    # Ekstraksi Judul
    extracted_title = None
    title_status = "not_found"
    if title_tag:
        if title_class:
            t_el = soup.find(title_tag, class_=lambda c: c and title_class.lower() in str(c).lower())
            if t_el:
                extracted_title = t_el.get_text(strip=True)
                title_status = "exact_match"
        if not extracted_title:
            t_el = soup.find(title_tag)
            if t_el:
                extracted_title = t_el.get_text(strip=True)
                title_status = "tag_only" if not title_class else "tag_fallback"

    if not extracted_title:
        for h in ["h1", "h2", "h3", "h4"]:
            h_el = soup.find(h)
            if h_el and len(h_el.get_text(strip=True)) > 5:
                extracted_title = h_el.get_text(strip=True)
                title_status = f"auto_{h}"
                break
    if not extracted_title and soup.title:
        extracted_title = soup.title.string.strip() if soup.title.string else None
        title_status = "page_title_fallback"

    # Ekstraksi Konten
    extracted_lines = []
    content_status = "not_found"
    c_box = None
    if content_tag:
        if content_class:
            c_box = soup.find(content_tag, class_=lambda c: c and content_class.lower() in str(c).lower())
            if c_box:
                content_status = "exact_match"
        if not c_box:
            c_box = soup.find(content_tag)
            if c_box and not content_class:
                content_status = "tag_only"
            elif c_box and content_class:
                content_status = "tag_fallback"

    if c_box:
        for el in c_box.find_all(['p', 'span', 'li', 'div', 'td']):
            txt = " ".join(el.get_text().split())
            if len(txt) > 8 and txt not in extracted_lines:
                extracted_lines.append(txt)

    if not extracted_lines:
        content_scope = soup.body or soup
        for p in content_scope.find_all(['p', 'li']):
            txt = " ".join(p.get_text().split())
            if len(txt) > 15 and txt not in extracted_lines:
                extracted_lines.append(txt)
        if extracted_lines:
            content_status = "body_fallback"

    # Rekomendasi class container yang ditemukan jika selector spesifik tidak pas
    suggested_classes = []
    if content_tag and content_status != "exact_match":
        for tag_el in soup.find_all(content_tag, limit=40):
            clss = tag_el.get("class", [])
            if isinstance(clss, list):
                for c in clss:
                    c_clean = str(c).strip()
                    if any(term in c_clean.lower() for term in ["content", "post", "entry", "article", "detail", "body", "desc", "card", "wrap", "prose"]):
                        if c_clean not in suggested_classes:
                            suggested_classes.append(c_clean)

    sample_preview = " | ".join(extracted_lines[:15]) if extracted_lines else "Tidak ada teks detail yang tertangkap."
    if len(sample_preview) > 400:
        sample_preview = sample_preview[:400] + "..."

    return {
        "status": "success",
        "http_code": http_code,
        "title": extracted_title or "(Judul tidak ditemukan)",
        "title_status": title_status,
        "content_lines_count": len(extracted_lines),
        "content_sample": sample_preview,
        "content_status": content_status,
        "suggested_classes": suggested_classes[:8],
        "is_ready": bool(extracted_title and len(extracted_lines) >= 1)
    }

# Fast-path CLI tanpa memuat PyTorch/Transformers (< 100ms)
if len(sys.argv) > 1:
    cmd = sys.argv[1]
    if cmd == "domains":
        all_cfg = get_all_kampus_config()
        domains = []
        for domain, conf in all_cfg.items():
            domains.append({
                "domain": domain,
                "nama_kampus": conf.get("nama_kampus", domain),
                "title_tag": conf.get("title_tag"),
                "title_class": conf.get("title_class"),
                "content_tag": conf.get("content_tag"),
                "content_class": conf.get("content_class"),
                "sample_url": conf.get("sample_url", ""),
                "is_custom": bool(conf.get("is_custom", domain not in KAMPUS_CONFIG))
            })
        domains.sort(key=lambda x: x["nama_kampus"].lower())
        print(json.dumps(domains, ensure_ascii=False))
        sys.exit(0)

    elif cmd == "test_selector":
        payload = _parse_cli_payload()
        res = test_selector_fast(payload)
        print(json.dumps(res, ensure_ascii=False))
        sys.exit(0)

    elif cmd == "save_domain":
        payload = _parse_cli_payload()
        try:
            saved = save_custom_domain(payload)
            print(json.dumps({"status": "success", "domain": saved}, ensure_ascii=False))
        except Exception as e:
            print(json.dumps({"status": "error", "message": str(e)}, ensure_ascii=False))
        sys.exit(0)

    elif cmd == "delete_domain":
        domain_name = sys.argv[2] if len(sys.argv) > 2 else ""
        if not domain_name:
            payload = _parse_cli_payload()
            domain_name = payload.get("domain", "")
        success = delete_custom_domain(domain_name)
        print(json.dumps({"status": "success" if success else "not_found", "domain": domain_name}, ensure_ascii=False))
        sys.exit(0)


import numpy as np
import pandas as pd
import torch

# Patch PyTorch 2.5+ / 2.11+ mega-cache artifact factory re-registration issue
try:
    import torch.compiler._cache as _torch_cache
    _orig_register = _torch_cache.CacheArtifactFactory.register
    @classmethod
    def _safe_register(cls, artifact_cls):
        if artifact_cls.type() in cls._artifact_types:
            return artifact_cls
        return _orig_register(artifact_cls)
    _torch_cache.CacheArtifactFactory.register = _safe_register
except Exception:
    pass

from torch.utils.data import Dataset, DataLoader
from torch.optim import AdamW
from sklearn.model_selection import train_test_split
from sklearn.metrics import accuracy_score, f1_score, classification_report
from transformers import (
    AutoTokenizer,
    AutoModelForSequenceClassification,
    AutoModel,
    BertForSequenceClassification,
    BertModel
)

# Daftar 2 Kategori Resmi Dokumen TA Bab 2 & Bab 3
DAFTAR_KATEGORI = ["Beasiswa Prestasi", "Beasiswa Ekonomi"]
LABEL_MAP = {"Beasiswa Prestasi": 0, "Beasiswa Ekonomi": 1}
INV_LABEL_MAP = {0: "Beasiswa Prestasi", 1: "Beasiswa Ekonomi"}

# Helper: Bersihkan Teks
def clean_text(text: str) -> str:
    if not isinstance(text, str):
        return ""
    text = text.lower()
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()
    return text

def tentukan_kategori_otomatis(judul: str, detail: str) -> str:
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

def get_registered_domains():
    """Mengembalikan daftar semua kampus/instansi terdaftar (26 bawaan + custom)."""
    result = []
    all_cfg = get_all_kampus_config()
    for domain, conf in all_cfg.items():
        result.append({
            "domain": domain,
            "nama_kampus": conf.get("nama_kampus", domain),
            "title_tag": conf.get("title_tag"),
            "title_class": conf.get("title_class"),
            "content_tag": conf.get("content_tag"),
            "content_class": conf.get("content_class"),
            "sample_url": conf.get("sample_url", ""),
            "is_custom": bool(conf.get("is_custom", domain not in KAMPUS_CONFIG))
        })
    # Urutkan berdasarkan nama kampus
    result.sort(key=lambda x: x["nama_kampus"].lower())
    return result

def crawl_webpage(url: str, selected_domain: str = None):
    """
    Scraping URL beasiswa menggunakan requests + BeautifulSoup dengan fallback pintar.
    Mendukung konfigurasi KAMPUS_CONFIG bawaan dan domain baru.
    """
    import requests
    from bs4 import BeautifulSoup

    if not url.startswith("http://") and not url.startswith("https://"):
        url = "https://" + url

    all_cfg = get_all_kampus_config()
    domain = urlparse(url).netloc.replace("www.", "")
    if selected_domain and selected_domain in all_cfg:
        domain = selected_domain

    headers = {
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36",
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Accept-Language": "id,en-US;q=0.9,en;q=0.8",
    }

    try:
        resp = requests.get(url, headers=headers, timeout=12)
        resp.raise_for_status()
        html = resp.text
    except Exception as e:
        raise RuntimeError(f"Gagal mengakses URL ({url}): {str(e)}")

    soup = BeautifulSoup(html, "html.parser")

    # Bersihkan skrip dan styling
    for tag in soup(["script", "style", "nav", "footer", "header", "noscript"]):
        tag.decompose()

    nama_kampus = all_cfg.get(domain, {}).get("nama_kampus", domain)
    title = None
    detail_lines = []

    # Strategi sesuai konfigurasi domain (bawaan & custom)
    if domain in all_cfg:
        conf = all_cfg[domain]
        t_tag = conf.get("title_tag")
        t_class = conf.get("title_class")
        c_tag = conf.get("content_tag")
        c_class = conf.get("content_class")

        if t_class:
            t_el = soup.find(t_tag, class_=lambda c: c and t_class in c)
        else:
            t_el = soup.find(t_tag) if t_tag else None

        if t_el:
            title = t_el.get_text(strip=True)

        if c_class:
            c_box = soup.find(c_tag, class_=lambda c: c and c_class in c)
        else:
            c_box = soup.find(c_tag) if c_tag else None

        if c_box:
            for el in c_box.find_all(['p', 'span', 'li', 'div', 'td']):
                txt = " ".join(el.get_text().split())
                if len(txt) > 5 and txt not in detail_lines:
                    detail_lines.append(txt)

    # Fallback jika judul belum ketemu
    if not title:
        for heading in ['h1', 'h2', 'h3', 'h4']:
            h_el = soup.find(heading)
            if h_el and len(h_el.get_text(strip=True)) > 5:
                title = h_el.get_text(strip=True)
                break

    if not title:
        title = soup.title.string.strip() if soup.title else f"Beasiswa {nama_kampus}"

    # Gabungkan nama kampus ke judul jika belum ada
    if nama_kampus and nama_kampus.lower() not in title.lower():
        title = f"{nama_kampus} - {title}"

    # Fallback detail
    if not detail_lines:
        content_scope = soup.body or soup
        for p in content_scope.find_all(['p', 'li']):
            txt = " ".join(p.get_text().split())
            if len(txt) > 15 and txt not in detail_lines:
                detail_lines.append(txt)

    full_detail = " | ".join(detail_lines[:25]) if detail_lines else "Informasi rincian program beasiswa telah diambil dari website resmi."

    return {
        "domain": domain,
        "nama_kampus": nama_kampus,
        "judul": title,
        "url": url,
        "detail": full_detail
    }

class ScholarshipDataset(Dataset):
    def __init__(self, texts, labels=None, tokenizer=None, max_len=512):
        self.encodings = tokenizer(
            list(texts),
            truncation=True,
            padding=True,
            max_length=max_len,
            return_tensors="pt"
        )
        self.labels = labels

    def __len__(self):
        return len(self.encodings['input_ids'])

    def __getitem__(self, idx):
        item = {key: val[idx] for key, val in self.encodings.items()}
        if self.labels is not None:
            item['label'] = torch.tensor(self.labels[idx], dtype=torch.long)
        return item

def load_indobert_pipeline():
    """Memuat Tokenizer dan Model IndoBERT dari folder lokal atau fallback"""
    device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
    
    # Resolusi path model lokal dengan file bobot safetensors/bin
    candidate_dirs = [
        MODEL_DIR,
        os.path.join(CURRENT_DIR, "models", "best_indobert_base_96_gridsearch"),
    ]
    resolved_dir = None
    for d in candidate_dirs:
        if os.path.exists(d) and (
            os.path.exists(os.path.join(d, "model.safetensors")) or 
            os.path.exists(os.path.join(d, "pytorch_model.bin"))
        ):
            resolved_dir = d
            break

    if not resolved_dir:
        resolved_dir = MODEL_DIR if os.path.exists(MODEL_DIR) else "indobenchmark/indobert-base-p1"

    is_local = os.path.exists(resolved_dir)

    # 1. Muat Tokenizer
    try:
        tokenizer = AutoTokenizer.from_pretrained(resolved_dir, local_files_only=is_local)
    except Exception:
        tokenizer = AutoTokenizer.from_pretrained("indobenchmark/indobert-base-p1")

    # 2. Muat Model Klasifikasi
    clf_model = None
    if is_local:
        # Coba muat langsung via BertForSequenceClassification
        try:
            clf_model = BertForSequenceClassification.from_pretrained(
                resolved_dir,
                local_files_only=True
            )
        except Exception:
            try:
                clf_model = AutoModelForSequenceClassification.from_pretrained(
                    resolved_dir,
                    local_files_only=True
                )
            except Exception:
                try:
                    clf_model = BertForSequenceClassification.from_pretrained(
                        resolved_dir,
                        num_labels=2,
                        id2label=INV_LABEL_MAP,
                        label2id=LABEL_MAP,
                        ignore_mismatched_sizes=True,
                        local_files_only=True
                    )
                except Exception:
                    clf_model = None

    if clf_model is None:
        try:
            clf_model = BertForSequenceClassification.from_pretrained(
                "indobenchmark/indobert-base-p1",
                num_labels=2,
                id2label=INV_LABEL_MAP,
                label2id=LABEL_MAP,
                ignore_mismatched_sizes=True
            )
        except Exception:
            clf_model = AutoModelForSequenceClassification.from_pretrained(
                "indobenchmark/indobert-base-p1",
                num_labels=2,
                id2label=INV_LABEL_MAP,
                label2id=LABEL_MAP,
                ignore_mismatched_sizes=True
            )

    clf_model.to(device)
    clf_model.eval()
    return tokenizer, clf_model, device

def extract_cls_embedding(text: str, tokenizer, clf_model, device) -> np.ndarray:
    """Ekstraksi Token [CLS] (768 Dimensi) dengan Normalisasi L2 Sesuai Bab 2 & 4"""
    cleaned = clean_text(text)
    if not cleaned:
        return np.zeros((768,), dtype=np.float32)

    base_model = clf_model.bert if hasattr(clf_model, 'bert') else clf_model.base_model
    inputs = tokenizer(cleaned, return_tensors="pt", truncation=True, max_length=512, padding=True)
    inputs = {k: v.to(device) for k, v in inputs.items()}

    with torch.no_grad():
        outputs = base_model(**inputs)

    cls_repr = outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()
    norm = np.linalg.norm(cls_repr)
    if norm > 0:
        cls_repr = cls_repr / norm

    return cls_repr

def classify_and_validate(text: str, tokenizer, clf_model, device):
    """Klasifikasi IndoBERT + Validasi Softmax Probabilities"""
    cleaned = clean_text(text)
    inputs = tokenizer(cleaned or "beasiswa", return_tensors="pt", truncation=True, max_length=512, padding=True)
    inputs = {k: v.to(device) for k, v in inputs.items()}

    with torch.no_grad():
        outputs = clf_model(**inputs)
        probs = torch.softmax(outputs.logits, dim=1).cpu().numpy()[0]

    pred_idx = int(np.argmax(probs))
    pred_label = INV_LABEL_MAP.get(pred_idx, "Beasiswa Prestasi")
    confidence = float(probs[pred_idx])

    return {
        "pred_label": pred_label,
        "confidence_pct": round(confidence * 100, 2),
        "prestasi_prob": round(float(probs[0]) * 100, 2),
        "ekonomi_prob": round(float(probs[1]) * 100, 2),
    }

def append_to_csv_datasets(data_entry: dict):
    """
    Menyimpan hasil ke hasil_scraping_beasiswa.csv dan data_beasiswa_clean.csv
    secara otomatis dan thread-safe.
    """
    # 1. Simpan ke hasil_scraping_beasiswa.csv
    file_scraped_exists = os.path.exists(CSV_SCRAPED_PATH)
    with open(CSV_SCRAPED_PATH, mode="a", newline="", encoding="utf-8-sig") as f:
        fieldnames = ["scraped_at", "domain", "judul", "kategori", "url", "detail"]
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        if not file_scraped_exists:
            writer.writeheader()
        writer.writerow({
            "scraped_at": data_entry.get("scraped_at", datetime.now().strftime("%Y-%m-%d %H:%M:%S")),
            "domain": data_entry.get("domain", ""),
            "judul": data_entry.get("judul", ""),
            "kategori": data_entry.get("kategori", ""),
            "url": data_entry.get("url", ""),
            "detail": data_entry.get("detail", "")
        })

    # 2. Simpan ke data_beasiswa_clean.csv
    file_clean_exists = os.path.exists(CSV_CLEAN_PATH)
    text_clean = clean_text(f"{data_entry.get('judul', '')} {data_entry.get('detail', '')}")
    tokens = text_clean.split()

    with open(CSV_CLEAN_PATH, mode="a", newline="", encoding="utf-8-sig") as f:
        fieldnames = ["domain", "judul", "kategori", "url", "detail", "text_clean", "tokens"]
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        if not file_clean_exists:
            writer.writeheader()
        writer.writerow({
            "domain": data_entry.get("domain", ""),
            "judul": data_entry.get("judul", ""),
            "kategori": data_entry.get("kategori", ""),
            "url": data_entry.get("url", ""),
            "detail": data_entry.get("detail", ""),
            "text_clean": text_clean,
            "tokens": str(tokens)
        })

    return text_clean

def update_embedding_matrix(new_vector: np.ndarray, new_row_data: dict):
    """Memperbarui matriks binary .npy dan CSV metadata embedded"""
    # Simpan/update .npy
    if os.path.exists(NPY_MATRIX_PATH):
        try:
            mat = np.load(NPY_MATRIX_PATH)
            mat = np.vstack([mat, new_vector.reshape(1, -1)])
        except Exception:
            mat = new_vector.reshape(1, -1)
    else:
        mat = new_vector.reshape(1, -1)
    np.save(NPY_MATRIX_PATH, mat)

    # Simpan/update CSV embedded
    file_emb_exists = os.path.exists(CSV_EMBEDDED_PATH)
    with open(CSV_EMBEDDED_PATH, mode="a", newline="", encoding="utf-8-sig") as f:
        fieldnames = ["domain", "judul", "kategori", "url", "detail", "text_clean", "vector_l2_norm"]
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        if not file_emb_exists:
            writer.writeheader()
        writer.writerow({
            "domain": new_row_data.get("domain", ""),
            "judul": new_row_data.get("judul", ""),
            "kategori": new_row_data.get("kategori", ""),
            "url": new_row_data.get("url", ""),
            "detail": new_row_data.get("detail", ""),
            "text_clean": new_row_data.get("text_clean", ""),
            "vector_l2_norm": ",".join(f"{v:.6f}" for v in new_vector)
        })

def process_crawling(payload: dict):
    """
    Eksekutor Alur Crawling Lengkap:
    1. Ekstraksi data via Crawler atau Input Manual
    2. Simpan ke CSV dataset
    3. Preprocessing NLP
    4. Ekstraksi Embedding Vektor IndoBERT 768-D
    5. Klasifikasi & Validasi
    """
    mode = payload.get("mode", "manual")  # 'domain' atau 'manual'
    url = payload.get("url", "").strip()
    selected_domain = payload.get("domain", "").strip()
    judul_manual = payload.get("judul", "").strip()
    kampus_manual = payload.get("nama_kampus", "").strip()
    detail_manual = payload.get("detail", "").strip()
    pilihan_kategori = payload.get("kategori", "").strip()

    if mode == "domain":
        if not url:
            raise ValueError("URL beasiswa wajib diisi untuk mode crawling instansi/domain.")
        crawled = crawl_webpage(url, selected_domain)
        domain = crawled["domain"]
        nama_kampus = crawled["nama_kampus"]
        judul = crawled["judul"]
        detail = crawled["detail"]
        url_final = crawled["url"]
    else:
        # Mode Manual
        if not judul_manual:
            raise ValueError("Judul beasiswa wajib diisi pada mode manual.")
        url_final = url or "https://beasiswa-manual.internal"
        domain = selected_domain or urlparse(url_final).netloc or "internal"
        nama_kampus = kampus_manual or domain
        judul = f"{nama_kampus} - {judul_manual}" if (nama_kampus and nama_kampus not in judul_manual) else judul_manual
        detail = detail_manual or "Detail persyaratan dan kriteria diinput secara manual oleh Administrator."

    # Tentukan Kategori: Jika dipilih manual gunakan pilihan, jika tidak / 'auto' gunakan keyword logic
    keyword_cat = tentukan_kategori_otomatis(judul, detail)
    if pilihan_kategori in DAFTAR_KATEGORI:
        kategori_final = pilihan_kategori
    else:
        kategori_final = keyword_cat

    data_entry = {
        "scraped_at": datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        "domain": domain,
        "nama_kampus": nama_kampus,
        "judul": judul,
        "kategori": kategori_final,
        "url": url_final,
        "detail": detail
    }

    # 1. Simpan ke CSV & Preproses NLP
    text_clean = append_to_csv_datasets(data_entry)
    data_entry["text_clean"] = text_clean

    # 2. Muat IndoBERT
    tokenizer, clf_model, device = load_indobert_pipeline()

    # 3. Ekstraksi Vektor [CLS] 768-D Normalisasi L2
    embedding_vector = extract_cls_embedding(text_clean, tokenizer, clf_model, device)
    update_embedding_matrix(embedding_vector, data_entry)

    # 4. Klasifikasi & Validasi
    clf_result = classify_and_validate(text_clean, tokenizer, clf_model, device)

    # Evaluasi kecocokan dengan kategori target
    is_valid = (clf_result["pred_label"] == kategori_final)
    validation_status = "Valid (Sesuai Prediksi Model IndoBERT)" if is_valid else f"Tervalidasi (Penyesuaian Manual: {kategori_final}, Prediksi Model: {clf_result['pred_label']})"

    return {
        "status": "success",
        "data": data_entry,
        "nlp": {
            "text_clean_sample": text_clean[:200] + "..." if len(text_clean) > 200 else text_clean,
            "tokens_count": len(text_clean.split()),
            "embedding_dimension": int(embedding_vector.shape[0]),
            "vector_sample": [round(float(x), 4) for x in embedding_vector[:8]],
            "predicted_category": clf_result["pred_label"],
            "confidence_pct": clf_result["confidence_pct"],
            "probabilities": {
                "Beasiswa Prestasi": clf_result["prestasi_prob"],
                "Beasiswa Ekonomi": clf_result["ekonomi_prob"]
            },
            "validation_status": validation_status
        }
    }

def retrain_and_evaluate(scholarship_data: dict = None):
    """
    Eksekutor Retrain Model Sesuai Permintaan Re-train saat Edit Beasiswa:
    1. Sinkronisasi perubahan edit ke CSV dataset
    2. Re-train / fine-tuning satu siklus adaptasi (epochs=2)
    3. Evaluasi metrik validasi (Accuracy, F1-Score, Loss)
    4. Simpan checkpoint bobot terbaik
    """
    start_time = time.time()

    # 1. Jika ada data beasiswa (batch list atau tunggal), update atau tambahkan sebagai row baru ke dataset CSV
    if scholarship_data:
        scholarship_list = scholarship_data.get("scholarships")
        if scholarship_list and isinstance(scholarship_list, list):
            df_clean = pd.read_csv(CSV_CLEAN_PATH) if os.path.exists(CSV_CLEAN_PATH) else pd.DataFrame(columns=["domain", "judul", "kategori", "url", "detail", "text_clean", "tokens"])
            for s in scholarship_list:
                nama = str(s.get("nama_beasiswa") or "").strip()
                if not nama:
                    continue
                kat = str(s.get("kategori") or "Beasiswa Prestasi").strip()
                deskripsi = str(s.get("deskripsi_beasiswa") or "").strip()
                kriteria = str(s.get("kriteria_persyaratan") or "").strip()
                kampus = str(s.get("penyelenggara_beasiswa") or "Umum").strip()
                link = str(s.get("link_pendaftaran") or "").strip()

                full_text = f"{nama} {kampus} {deskripsi} {kriteria}".strip()
                text_clean = clean_text(full_text)
                tokens = text_clean.split()

                matched_idx = df_clean[df_clean['judul'].str.lower() == nama.lower()].index
                if len(matched_idx) > 0:
                    df_clean.loc[matched_idx[0], 'kategori'] = kat
                    df_clean.loc[matched_idx[0], 'detail'] = f"{deskripsi} | {kriteria}"
                    df_clean.loc[matched_idx[0], 'text_clean'] = text_clean
                    df_clean.loc[matched_idx[0], 'tokens'] = str(tokens)
                    df_clean.loc[matched_idx[0], 'domain'] = kampus
                    df_clean.loc[matched_idx[0], 'url'] = link
                else:
                    new_row = {
                        "domain": kampus,
                        "judul": nama,
                        "kategori": kat,
                        "url": link,
                        "detail": f"{deskripsi} | {kriteria}",
                        "text_clean": text_clean,
                        "tokens": str(tokens)
                    }
                    df_clean = pd.concat([df_clean, pd.DataFrame([new_row])], ignore_index=True)
            df_clean.to_csv(CSV_CLEAN_PATH, index=False, encoding="utf-8-sig")
        elif scholarship_data.get("nama_beasiswa"):
            nama = str(scholarship_data.get("nama_beasiswa") or "").strip()
            kat = str(scholarship_data.get("kategori") or "Beasiswa Prestasi").strip()
            deskripsi = str(scholarship_data.get("deskripsi_beasiswa") or "").strip()
            kriteria = str(scholarship_data.get("kriteria_persyaratan") or "").strip()
            kampus = str(scholarship_data.get("penyelenggara_beasiswa") or "Umum").strip()
            link = str(scholarship_data.get("link_pendaftaran") or "").strip()

            full_text = f"{nama} {kampus} {deskripsi} {kriteria}".strip()
            text_clean = clean_text(full_text)
            tokens = text_clean.split()

            df_clean = pd.read_csv(CSV_CLEAN_PATH) if os.path.exists(CSV_CLEAN_PATH) else pd.DataFrame(columns=["domain", "judul", "kategori", "url", "detail", "text_clean", "tokens"])

            matched_idx = df_clean[df_clean['judul'].str.lower() == nama.lower()].index
            if len(matched_idx) > 0:
                df_clean.loc[matched_idx[0], 'kategori'] = kat
                df_clean.loc[matched_idx[0], 'detail'] = f"{deskripsi} | {kriteria}"
                df_clean.loc[matched_idx[0], 'text_clean'] = text_clean
                df_clean.loc[matched_idx[0], 'tokens'] = str(tokens)
                df_clean.loc[matched_idx[0], 'domain'] = kampus
                df_clean.loc[matched_idx[0], 'url'] = link
            else:
                new_row = {
                    "domain": kampus,
                    "judul": nama,
                    "kategori": kat,
                    "url": link,
                    "detail": f"{deskripsi} | {kriteria}",
                    "text_clean": text_clean,
                    "tokens": str(tokens)
                }
                df_clean = pd.concat([df_clean, pd.DataFrame([new_row])], ignore_index=True)

            df_clean.to_csv(CSV_CLEAN_PATH, index=False, encoding="utf-8-sig")

    # 2. Muat Dataset Bersih untuk Training
    if not os.path.exists(CSV_CLEAN_PATH):
        raise FileNotFoundError(f"File {CSV_CLEAN_PATH} tidak ditemukan.")

    df = pd.read_csv(CSV_CLEAN_PATH).dropna(subset=['text_clean', 'kategori']).reset_index(drop=True)
    df['label'] = df['kategori'].map(LABEL_MAP).fillna(0).astype(int)

    train_texts, val_texts, train_labels, val_labels = train_test_split(
        df['text_clean'].tolist(),
        df['label'].tolist(),
        test_size=0.2,
        random_state=42,
        stratify=df['label']
    )

    # 3. Setup Model & Tokenizer
    device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
    is_local = os.path.exists(MODEL_DIR)
    model_source = MODEL_DIR if is_local else "indobenchmark/indobert-base-p1"

    try:
        tokenizer = AutoTokenizer.from_pretrained(model_source, local_files_only=is_local)
    except Exception:
        tokenizer = AutoTokenizer.from_pretrained("indobenchmark/indobert-base-p1")

    try:
        clf_model = BertForSequenceClassification.from_pretrained(
            model_source,
            num_labels=2,
            id2label=INV_LABEL_MAP,
            label2id=LABEL_MAP,
            ignore_mismatched_sizes=True,
            local_files_only=is_local
        )
    except Exception:
        try:
            clf_model = AutoModelForSequenceClassification.from_pretrained(
                model_source,
                num_labels=2,
                id2label=INV_LABEL_MAP,
                label2id=LABEL_MAP,
                ignore_mismatched_sizes=True,
                local_files_only=is_local
            )
        except Exception:
            clf_model = BertForSequenceClassification.from_pretrained(
                "indobenchmark/indobert-base-p1",
                num_labels=2,
                id2label=INV_LABEL_MAP,
                label2id=LABEL_MAP,
                ignore_mismatched_sizes=True
            )

    clf_model.to(device)

    # Optimasi CPU: Bekukan seluruh encoder BERT, latih pooler + classifier head untuk adaptasi cepat
    if hasattr(clf_model, 'bert'):
        for param in clf_model.bert.parameters():
            param.requires_grad = False
        if hasattr(clf_model.bert, 'pooler') and clf_model.bert.pooler:
            for param in clf_model.bert.pooler.parameters():
                param.requires_grad = True

    train_dataset = ScholarshipDataset(train_texts, train_labels, tokenizer=tokenizer, max_len=128)
    val_dataset = ScholarshipDataset(val_texts, val_labels, tokenizer=tokenizer, max_len=128)

    train_loader = DataLoader(train_dataset, batch_size=16, shuffle=True)
    val_loader = DataLoader(val_dataset, batch_size=16, shuffle=False)

    trainable_params = [p for p in clf_model.parameters() if p.requires_grad]
    optimizer = AdamW(trainable_params, lr=3e-5, weight_decay=0.01)

    # Training adaptasi cepat (2 epochs untuk efisiensi latensi web)
    epochs = 2
    last_train_loss = 0.0
    last_val_loss = 0.0

    for epoch in range(1, epochs + 1):
        clf_model.train()
        total_train_loss = 0.0
        for batch in train_loader:
            optimizer.zero_grad()
            input_ids = batch['input_ids'].to(device)
            attention_mask = batch['attention_mask'].to(device)
            labels = batch['label'].to(device)
            outputs = clf_model(input_ids=input_ids, attention_mask=attention_mask, labels=labels)
            loss = outputs.loss
            loss.backward()
            optimizer.step()
            total_train_loss += loss.item()

        last_train_loss = total_train_loss / len(train_loader)

        clf_model.eval()
        total_val_loss = 0.0
        with torch.no_grad():
            for batch in val_loader:
                input_ids = batch['input_ids'].to(device)
                attention_mask = batch['attention_mask'].to(device)
                labels = batch['label'].to(device)
                outputs = clf_model(input_ids=input_ids, attention_mask=attention_mask, labels=labels)
                total_val_loss += outputs.loss.item()
        last_val_loss = total_val_loss / len(val_loader)

    # Evaluasi Prediksi
    clf_model.eval()
    val_preds = []
    with torch.no_grad():
        for batch in val_loader:
            input_ids = batch['input_ids'].to(device)
            attention_mask = batch['attention_mask'].to(device)
            outputs = clf_model(input_ids=input_ids, attention_mask=attention_mask)
            val_preds.extend(torch.argmax(outputs.logits, dim=1).cpu().numpy())

    val_acc = accuracy_score(val_labels, val_preds) * 100
    val_f1 = f1_score(val_labels, val_preds, average='macro') * 100
    duration = time.time() - start_time

    # 4. Simpan Bobot Model yang Telah Dilatih Ulang
    os.makedirs(MODEL_DIR, exist_ok=True)
    clf_model.save_pretrained(MODEL_DIR)
    tokenizer.save_pretrained(MODEL_DIR)

    return {
        "status": "success",
        "total_dataset": len(df),
        "train_samples": len(train_texts),
        "val_samples": len(val_texts),
        "val_accuracy": round(val_acc, 2),
        "val_f1": round(val_f1, 2),
        "train_loss": round(last_train_loss, 4),
        "val_loss": round(last_val_loss, 4),
        "epochs_run": epochs,
        "duration_seconds": round(duration, 2),
        "saved_path": MODEL_DIR
    }

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Scholarship Recommendation AI Pipeline Engine")
    subparsers = parser.add_subparsers(dest="command")

    # Command: domains
    subparsers.add_parser("domains")

    # Command: crawl
    crawl_parser = subparsers.add_parser("crawl")
    crawl_parser.add_argument("--json", type=str, required=False, help="JSON input data or base64")
    crawl_parser.add_argument("--file", type=str, required=False, help="Path to JSON file")

    # Command: retrain
    retrain_parser = subparsers.add_parser("retrain")
    retrain_parser.add_argument("--json", type=str, required=False, help="JSON scholarship update data or base64")
    retrain_parser.add_argument("--file", type=str, required=False, help="Path to JSON file")

    args = parser.parse_args()

    def parse_payload(args):
        if hasattr(args, 'file') and args.file and os.path.exists(args.file):
            with open(args.file, 'r', encoding='utf-8') as f:
                return json.load(f)
        if hasattr(args, 'json') and args.json:
            raw = args.json.strip()
            # Coba decode base64 jika bukan diawali '{'
            if not raw.startswith('{'):
                try:
                    import base64
                    decoded = base64.b64decode(raw).decode('utf-8')
                    return json.loads(decoded)
                except Exception:
                    pass
            return json.loads(raw)
        return {}

    if args.command == "domains":
        domains = get_registered_domains()
        print(json.dumps(domains, ensure_ascii=False))
    elif args.command == "crawl":
        try:
            payload = parse_payload(args)
            result = process_crawling(payload)
            print(json.dumps(result, ensure_ascii=False))
        except Exception as e:
            err = {"status": "error", "message": str(e)}
            print(json.dumps(err, ensure_ascii=False))
            sys.exit(1)
    elif args.command == "retrain":
        try:
            payload = parse_payload(args)
            result = retrain_and_evaluate(payload)
            print(json.dumps(result, ensure_ascii=False))
        except Exception as e:
            err = {"status": "error", "message": str(e)}
            print(json.dumps(err, ensure_ascii=False))
            sys.exit(1)
    else:
        parser.print_help()
