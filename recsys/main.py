import os

if "USERNAME" not in os.environ:
    os.environ["USERNAME"] = os.environ.get("USER") or "admin"
if "USER" not in os.environ:
    os.environ["USER"] = os.environ["USERNAME"]
if "LOGNAME" not in os.environ:
    os.environ["LOGNAME"] = os.environ["USERNAME"]

import re
import os
import json
import logging
from datetime import datetime
from typing import List, Optional
import numpy as np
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

from contextlib import asynccontextmanager
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from transformers import AutoTokenizer, AutoModelForSequenceClassification, AutoModel
from sklearn.metrics.pairwise import cosine_similarity

# Configure logging
logging.basicConfig(level=logging.INFO, format="%(asctime)s - %(levelname)s - %(message)s")
logger = logging.getLogger("recsys-indobert")

@asynccontextmanager
async def lifespan(app: FastAPI):
    if "model_manager" in globals():
        model_manager.load_model()
    yield

app = FastAPI(
    title="Scholarship Recommendation Engine (Fine-Tuned IndoBERT)",
    description="API Inferensi Rekomendasi Beasiswa menggunakan model IndoBERT hasil Fine-Tuning dan Cosine Similarity.",
    version="2.0.0",
    lifespan=lifespan
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Direktori Model Fine-Tuning Lokal & State Aktif
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
MODELS_DIR = os.path.join(CURRENT_DIR, "models")
ACTIVE_MODEL_FILE = os.path.join(CURRENT_DIR, "active_model.json")
DEFAULT_MODEL_NAME = "best_indobert_scholarship"

def get_persisted_active_model() -> str:
    """Membaca model aktif dari active_model.json atau fallback ke default"""
    if os.path.exists(ACTIVE_MODEL_FILE):
        try:
            with open(ACTIVE_MODEL_FILE, "r", encoding="utf-8") as f:
                data = json.load(f)
                name = data.get("active_model")
                if name and os.path.isdir(os.path.join(MODELS_DIR, name)):
                    return name
        except Exception as e:
            logger.warning(f"Gagal membaca {ACTIVE_MODEL_FILE}: {e}")
    
    # Cek apakah default model ada
    if os.path.isdir(os.path.join(MODELS_DIR, DEFAULT_MODEL_NAME)):
        return DEFAULT_MODEL_NAME
        
    # Jika tidak ada, ambil folder pertama yang valid di models/
    if os.path.exists(MODELS_DIR):
        dirs = [d for d in os.listdir(MODELS_DIR) if os.path.isdir(os.path.join(MODELS_DIR, d))]
        if dirs:
            return dirs[0]
            
    return DEFAULT_MODEL_NAME

def save_persisted_active_model(model_name: str):
    """Menyimpan model aktif ke file JSON lokal agar persisten saat server restart"""
    try:
        with open(ACTIVE_MODEL_FILE, "w", encoding="utf-8") as f:
            json.dump({
                "active_model": model_name,
                "updated_at": datetime.now().isoformat()
            }, f, indent=2)
    except Exception as e:
        logger.error(f"Gagal menyimpan {ACTIVE_MODEL_FILE}: {e}")

# Preprocessing Text Sesuai Metodologi Skripsi / Colab
def clean_text(text: str) -> str:
    if not isinstance(text, str):
        return ""
    text = text.lower()
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()
    return text

def inspect_model_dir(dir_name: str, active_name: str) -> Optional[dict]:
    """Memeriksa integritas file model (config, weights, tokenizer) dan ukuran disk"""
    folder_path = os.path.join(MODELS_DIR, dir_name)
    if not os.path.isdir(folder_path):
        return None
        
    files = os.listdir(folder_path)
    has_config = "config.json" in files
    has_weights = any(f.endswith(".safetensors") or f.endswith(".bin") for f in files)
    has_tokenizer = any("tokenizer" in f or "vocab" in f for f in files)
    
    total_size = sum(
        os.path.getsize(os.path.join(folder_path, f))
        for f in files if os.path.isfile(os.path.join(folder_path, f))
    )
    size_mb = round(total_size / (1024 * 1024), 2)
    
    architectures = []
    hidden_size = 768
    config_path = os.path.join(folder_path, "config.json")
    if has_config and os.path.isfile(config_path):
        try:
            with open(config_path, "r", encoding="utf-8") as cf:
                cdata = json.load(cf)
                architectures = cdata.get("architectures", [])
                hidden_size = cdata.get("hidden_size", 768)
        except Exception:
            pass

    is_valid = has_config and has_weights
    
    return {
        "name": dir_name,
        "folder_path": folder_path,
        "has_config": has_config,
        "has_weights": has_weights,
        "has_tokenizer": has_tokenizer,
        "is_valid": is_valid,
        "size_mb": size_mb,
        "architectures": architectures,
        "hidden_size": hidden_size,
        "files_count": len(files),
        "is_active": (dir_name == active_name)
    }

class IndoBERTModelManager:
    """Manajer Model IndoBERT Fine-Tuned dengan Dukungan Dynamic Hot-Switching"""
    def __init__(self, initial_model_name: str):
        self.model_name = initial_model_name
        self.model_path = os.path.join(MODELS_DIR, initial_model_name)
        self.tokenizer = None
        self.base_model = None
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
        self.is_loaded = False
        self.loaded_at = None

    def load_model(self, model_name: Optional[str] = None):
        if model_name:
            self.model_name = model_name
            self.model_path = os.path.join(MODELS_DIR, model_name)

        # Bebaskan memori model sebelumnya
        if self.base_model is not None or self.tokenizer is not None:
            del self.base_model
            del self.tokenizer
            self.base_model = None
            self.tokenizer = None
            import gc
            gc.collect()
            if torch.cuda.is_available():
                torch.cuda.empty_cache()

        try:
            logger.info(f"Memuat tokenizer dan model dari: {self.model_path} pada device {self.device}")
            self.tokenizer = AutoTokenizer.from_pretrained(self.model_path)
            
            # Coba load dari AutoModelForSequenceClassification (arsitektur fine-tuning)
            try:
                clf_model = AutoModelForSequenceClassification.from_pretrained(self.model_path)
                self.base_model = clf_model.bert if hasattr(clf_model, 'bert') else clf_model.base_model
            except Exception:
                # Fallback ke AutoModel
                self.base_model = AutoModel.from_pretrained(self.model_path)

            self.base_model.to(self.device)
            self.base_model.eval()
            self.is_loaded = True
            self.loaded_at = datetime.now().isoformat()
            logger.info(f"Model [{self.model_name}] BERHASIL dimuat.")
            save_persisted_active_model(self.model_name)
            return True, f"Model '{self.model_name}' berhasil dimuat."
        except Exception as e:
            logger.error(f"Gagal memuat model dari {self.model_path}: {e}")
            logger.warning("Mencoba memuat base model default HuggingFace 'indobenchmark/indobert-base-p1'...")
            try:
                self.tokenizer = AutoTokenizer.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model = AutoModel.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model.to(self.device)
                self.base_model.eval()
                self.is_loaded = True
                self.loaded_at = datetime.now().isoformat()
                logger.info("Base IndoBERT berhasil dimuat sebagai fallback.")
                return False, f"Gagal memuat {self.model_name}: {e}. Menggunakan fallback base IndoBERT."
            except Exception as e2:
                logger.critical(f"Gagal memuat fallback model: {e2}")
                self.is_loaded = False
                return False, f"Gagal memuat model: {e2}"

    def extract_cls_embedding(self, text: str) -> np.ndarray:
        """
        Ekstraksi Token [CLS] (indeks ke-0) berdimensi 768 dengan Normalisasi L2
        persis seperti di extractionEmbeddingBeasiswa.py & extractionEmbeddingSiswa.py
        """
        cleaned = clean_text(text)
        if not cleaned:
            return np.zeros((768,), dtype=np.float32)

        inputs = self.tokenizer(
            cleaned,
            return_tensors="pt",
            truncation=True,
            max_length=512,
            padding=True
        )
        inputs = {k: v.to(self.device) for k, v in inputs.items()}

        with torch.no_grad():
            outputs = self.base_model(**inputs)

        # Token [CLS] (indeks 0 pada sequence)
        cls_repr = outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()

        # Normalisasi L2: v = v / ||v||_2
        norm = np.linalg.norm(cls_repr)
        if norm > 0:
            cls_repr = cls_repr / norm

        return cls_repr

    def extract_batch_embeddings(self, texts: List[str], batch_size: int = 16) -> np.ndarray:
        all_embeddings = []
        cleaned_texts = [clean_text(t) or "beasiswa" for t in texts]

        for i in range(0, len(cleaned_texts), batch_size):
            batch = cleaned_texts[i:i + batch_size]
            inputs = self.tokenizer(
                batch,
                return_tensors="pt",
                truncation=True,
                max_length=512,
                padding=True
            )
            inputs = {k: v.to(self.device) for k, v in inputs.items()}

            with torch.no_grad():
                outputs = self.base_model(**inputs)

            # Ekstraksi [CLS] untuk seluruh batch
            cls_batch = outputs.last_hidden_state[:, 0, :].cpu().numpy()

            # Normalisasi L2 per baris
            norms = np.linalg.norm(cls_batch, axis=1, keepdims=True)
            norms[norms == 0] = 1.0
            cls_batch_norm = cls_batch / norms

            all_embeddings.append(cls_batch_norm)

        return np.vstack(all_embeddings)

INITIAL_MODEL_NAME = get_persisted_active_model()
model_manager = IndoBERTModelManager(INITIAL_MODEL_NAME)

# Request & Response Schemas
class ScholarshipItem(BaseModel):
    id: int
    title: str
    text_kriteria: Optional[str] = ""

class RecommendationRequest(BaseModel):
    user_id: int
    profile_text: str = Field(..., min_length=1, description="Teks profil akademik, prestasi, organisasi, peminatan")
    scholarships: List[ScholarshipItem] = Field(..., description="Daftar beasiswa aktif dari database")

class RecommendationResult(BaseModel):
    scholarship_id: int
    score: float = Field(..., description="Skor persentase kecocokan (0.0% - 100.0%)")
    rank: int

class SwitchModelRequest(BaseModel):
    model_name: str

class TestModelRequest(BaseModel):
    text: Optional[str] = "Mahasiswa berprestasi bidang teknologi dan sains komputer dengan IPK tinggi"

class HealthResponse(BaseModel):
    status: str
    active_model: str
    model_path: str
    is_model_loaded: bool
    device: str
    loaded_at: Optional[str] = None

@app.get("/", response_model=HealthResponse)
def root():
    return HealthResponse(
        status="running",
        active_model=model_manager.model_name,
        model_path=model_manager.model_path,
        is_model_loaded=model_manager.is_loaded,
        device=str(model_manager.device),
        loaded_at=model_manager.loaded_at
    )

@app.get("/models")
def list_models():
    """Mengembalikan daftar semua folder model dalam recsys/models dan status model aktif"""
    if not os.path.exists(MODELS_DIR):
        os.makedirs(MODELS_DIR, exist_ok=True)
    
    model_dirs = sorted([d for d in os.listdir(MODELS_DIR) if os.path.isdir(os.path.join(MODELS_DIR, d))])
    models_info = []
    for d in model_dirs:
        info = inspect_model_dir(d, model_manager.model_name)
        if info:
            models_info.append(info)
            
    return {
        "status": "success",
        "active_model": model_manager.model_name,
        "is_model_loaded": model_manager.is_loaded,
        "device": str(model_manager.device),
        "total_models": len(models_info),
        "models": models_info
    }

@app.post("/models/switch")
def switch_model(req: SwitchModelRequest):
    """Mengganti model aktif ke model yang dipilih secara instan (hot-switching)"""
    target_dir = os.path.join(MODELS_DIR, req.model_name)
    if not os.path.isdir(target_dir):
        raise HTTPException(status_code=404, detail=f"Folder model '{req.model_name}' tidak ditemukan di {MODELS_DIR}")
    
    success, msg = model_manager.load_model(req.model_name)
    if not success:
        raise HTTPException(status_code=500, detail=msg)
        
    return {
        "success": True,
        "message": f"Model berhasil diganti menjadi '{req.model_name}'.",
        "active_model": model_manager.model_name,
        "is_model_loaded": model_manager.is_loaded,
        "device": str(model_manager.device),
        "loaded_at": model_manager.loaded_at
    }

@app.post("/models/test")
def test_model(req: TestModelRequest):
    """Menguji inferensi embedding teks dengan model aktif saat ini"""
    if not model_manager.is_loaded:
        raise HTTPException(status_code=503, detail="Model belum siap atau sedang dimuat.")
    
    import time
    start = time.time()
    vector = model_manager.extract_cls_embedding(req.text)
    latency_ms = round((time.time() - start) * 1000, 2)
    
    return {
        "status": "success",
        "model_name": model_manager.model_name,
        "input_text": req.text,
        "vector_dimension": int(len(vector)),
        "vector_norm": float(np.linalg.norm(vector)),
        "sample_values": [float(round(v, 4)) for v in vector[:5]],
        "latency_ms": latency_ms
    }

@app.post("/recommend", response_model=List[RecommendationResult])
def recommend(data: RecommendationRequest):
    """
    Endpoint inferensi rekomendasi:
    1. Preprocessing teks profil user dan kriteria beasiswa
    2. Ekstraksi vektor embedding [CLS] Token 768-D dengan IndoBERT
    3. Perhitungan Cosine Similarity
    4. Pengurutan peringkat (Ranking) & Skor Persentase
    """
    if not data.scholarships:
        return []

    if not model_manager.is_loaded:
        raise HTTPException(status_code=503, detail="Model IndoBERT sedang dalam proses pemuatan.")

    # 1. Ekstraksi Vektor Profil User
    user_vector = model_manager.extract_cls_embedding(data.profile_text).reshape(1, -1)

    # 2. Ekstraksi Vektor Semua Beasiswa
    scholarship_texts = [
        s.text_kriteria if s.text_kriteria and s.text_kriteria.strip() else s.title
        for s in data.scholarships
    ]
    scholarship_vectors = model_manager.extract_batch_embeddings(scholarship_texts)

    # 3. Hitung Cosine Similarity (Persamaan 2.1 Bab 2)
    # shape: (1, N)
    sim_scores = cosine_similarity(user_vector, scholarship_vectors).flatten()

    # 4. Format Hasil Skor & Ranking
    raw_results = []
    for idx, s in enumerate(data.scholarships):
        raw_sim = float(sim_scores[idx])
        # Pastikan berada di rentang 0.0 s/d 1.0 lalu konversi ke persentase (0% - 100%)
        clipped_sim = max(0.0, min(1.0, raw_sim))
        percentage = round(clipped_sim * 100, 2)

        raw_results.append({
            "scholarship_id": s.id,
            "score": percentage
        })

    # Urutkan berdasarkan skor tertinggi (Descending)
    raw_results.sort(key=lambda x: x["score"], reverse=True)

    # Beri nomor ranking
    final_ranked = [
        RecommendationResult(
            scholarship_id=item["scholarship_id"],
            score=item["score"],
            rank=i + 1
        )
        for i, item in enumerate(raw_results)
    ]

    return final_ranked

class CrawlRequest(BaseModel):
    mode: str = "manual"
    url: Optional[str] = ""
    domain: Optional[str] = ""
    nama_kampus: Optional[str] = ""
    judul: Optional[str] = ""
    detail: Optional[str] = ""
    kategori: Optional[str] = ""

class RetrainRequest(BaseModel):
    id: Optional[int] = None
    nama_beasiswa: Optional[str] = ""
    penyelenggara_beasiswa: Optional[str] = ""
    kategori: Optional[str] = ""
    deskripsi_beasiswa: Optional[str] = ""
    kriteria_persyaratan: Optional[str] = ""
    link_pendaftaran: Optional[str] = ""
    scholarships: Optional[List[dict]] = None
    total: Optional[int] = None

@app.get("/domains")
def domains():
    try:
        from pipeline_manager import get_registered_domains
        return get_registered_domains()
    except Exception as e:
        logger.error(f"Error fetching domains: {e}")
        raise HTTPException(status_code=500, detail=str(e))

@app.post("/crawl")
def crawl(req: CrawlRequest):
    try:
        from pipeline_manager import process_crawling
        res = process_crawling(req.dict())
        return res
    except Exception as e:
        logger.error(f"Error during crawl pipeline: {e}")
        raise HTTPException(status_code=400, detail=str(e))

@app.post("/retrain")
def retrain(req: RetrainRequest):
    try:
        from pipeline_manager import retrain_and_evaluate
        res = retrain_and_evaluate(req.dict())
        # Reload model manager with new weights
        model_manager.load_model()
        return res
    except Exception as e:
        logger.error(f"Error during retraining: {e}")
        raise HTTPException(status_code=400, detail=str(e))

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="127.0.0.1", port=8001)

