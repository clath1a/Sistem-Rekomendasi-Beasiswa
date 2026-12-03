import os

if "USERNAME" not in os.environ:
    os.environ["USERNAME"] = os.environ.get("USER") or "admin"
if "USER" not in os.environ:
    os.environ["USER"] = os.environ["USERNAME"]
if "LOGNAME" not in os.environ:
    os.environ["LOGNAME"] = os.environ["USERNAME"]

import re
import sys
import json
import logging
import subprocess
import threading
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

logging.basicConfig(level=logging.INFO, format="%(asctime)s - %(levelname)s - %(message)s")
logger = logging.getLogger("recsys-indobert")

@asynccontextmanager
async def lifespan(app: FastAPI):
    if "model_manager" in globals():
        model_manager.load_model()
    yield

app = FastAPI(
    title="Scholarship Recommendation Engine (Fine-Tuned IndoBERT)",
    description="API Inferensi Rekomendasi Beasiswa menggunakan model IndoBERT (indobert_base_48_combination) dan Cosine Similarity.",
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

CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
MODELS_DIR = os.path.join(CURRENT_DIR, "models")
ACTIVE_MODEL_NAME = "indobert_base_48_combination"

def clean_text(text: str) -> str:
    """Preprocessing teks sesuai metodologi (Cleaning / Noise Removal lalu Case Folding)"""
    if not isinstance(text, str):
        return ""
    # 1. Cleaning Data / Noise Removal
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-zA-Z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()

    # 2. Case Folding
    text = text.lower()

    return text

class IndoBERTModelManager:
    """Manajer Model IndoBERT Fine-Tuned (indobert_base_48_combination)"""
    def __init__(self, model_name: str = ACTIVE_MODEL_NAME):
        self.model_name = model_name
        self.model_path = os.path.join(MODELS_DIR, model_name)
        self.tokenizer = None
        self.base_model = None
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
        self.is_loaded = False
        self.loaded_at = None

    def load_model(self):
        try:
            logger.info(f"Memuat tokenizer dan model dari: {self.model_path} pada device {self.device}")
            self.tokenizer = AutoTokenizer.from_pretrained(self.model_path)

            try:
                clf_model = AutoModelForSequenceClassification.from_pretrained(self.model_path)
                self.base_model = clf_model.bert if hasattr(clf_model, 'bert') else clf_model.base_model
            except Exception:
                self.base_model = AutoModel.from_pretrained(self.model_path)

            self.base_model.to(self.device)
            self.base_model.eval()
            self.is_loaded = True
            self.loaded_at = datetime.now().isoformat()
            logger.info(f"Model [{self.model_name}] BERHASIL dimuat.")
            return True
        except Exception as e:
            logger.error(f"Gagal memuat model dari {self.model_path}: {e}")
            try:
                self.tokenizer = AutoTokenizer.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model = AutoModel.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model.to(self.device)
                self.base_model.eval()
                self.is_loaded = True
                self.loaded_at = datetime.now().isoformat()
                return False
            except Exception as e2:
                logger.critical(f"Gagal memuat fallback model: {e2}")
                self.is_loaded = False
                return False

    def extract_cls_embedding(self, text: str) -> np.ndarray:
        """Ekstraksi Token [CLS] berdimensi 768 dengan Normalisasi L2"""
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

        cls_repr = outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()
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

            cls_batch = outputs.last_hidden_state[:, 0, :].cpu().numpy()
            norms = np.linalg.norm(cls_batch, axis=1, keepdims=True)
            norms[norms == 0] = 1.0
            cls_batch_norm = cls_batch / norms
            all_embeddings.append(cls_batch_norm)

        return np.vstack(all_embeddings)

model_manager = IndoBERTModelManager(ACTIVE_MODEL_NAME)

class ScholarshipItem(BaseModel):
    id: int
    title: str
    text_kriteria: Optional[str] = ""

class RecommendationRequest(BaseModel):
    user_id: int
    profile_text: str = Field(..., min_length=1, description="Teks profil siswa")
    scholarships: List[ScholarshipItem] = Field(..., description="Daftar kandidat beasiswa")

class RecommendationResult(BaseModel):
    scholarship_id: int
    score: float = Field(..., description="Skor persentase kecocokan (0.0% - 100.0%)")
    rank: int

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

@app.post("/recommend", response_model=List[RecommendationResult])
def recommend(data: RecommendationRequest):
    if not data.scholarships:
        return []

    if not model_manager.is_loaded:
        raise HTTPException(status_code=503, detail="Model IndoBERT sedang dalam proses pemuatan.")

    user_vector = model_manager.extract_cls_embedding(data.profile_text).reshape(1, -1)

    scholarship_texts = [
        s.text_kriteria if s.text_kriteria and s.text_kriteria.strip() else s.title
        for s in data.scholarships
    ]
    scholarship_vectors = model_manager.extract_batch_embeddings(scholarship_texts)

    sim_scores = cosine_similarity(user_vector, scholarship_vectors).flatten()

    raw_results = []
    for idx, s in enumerate(data.scholarships):
        raw_sim = float(sim_scores[idx])
        clipped_sim = max(0.0, min(1.0, raw_sim))
        percentage = round(clipped_sim * 100, 2)

        raw_results.append({
            "scholarship_id": s.id,
            "score": percentage
        })

    raw_results.sort(key=lambda x: x["score"], reverse=True)

    return [
        RecommendationResult(
            scholarship_id=item["scholarship_id"],
            score=item["score"],
            rank=i + 1
        )
        for i, item in enumerate(raw_results)
    ]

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
        return process_crawling(req.model_dump())
    except Exception as e:
        logger.error(f"Error during crawl pipeline: {e}")
        raise HTTPException(status_code=400, detail=str(e))

RETRAIN_STATUS_FILE = os.path.join(os.path.dirname(os.path.abspath(__file__)), "retrain_status.json")
_retrain_lock = threading.Lock()
_retrain_state = {
    "status": "idle",  # idle | running | completed | failed
    "started_at": None,
    "finished_at": None,
    "total_dataset": 0,
    "val_accuracy": None,
    "val_f1": None,
    "error": None,
    "message": "",
}


def _save_retrain_state():
    try:
        tmp_path = RETRAIN_STATUS_FILE + ".tmp"
        with open(tmp_path, "w", encoding="utf-8") as f:
            json.dump(_retrain_state, f, ensure_ascii=False, indent=2)
        os.replace(tmp_path, RETRAIN_STATUS_FILE)
    except Exception as e:
        logger.warning(f"Gagal menyimpan retrain_status.json: {e}")


# Reset status "running" yang tertinggal jika server baru dinyalakan ulang
if os.path.exists(RETRAIN_STATUS_FILE):
    try:
        with open(RETRAIN_STATUS_FILE, "r", encoding="utf-8") as f:
            saved = json.load(f)
        if isinstance(saved, dict):
            if saved.get("status") == "running":
                saved["status"] = "idle"
                saved["message"] = ""
            _retrain_state.update(saved)
    except Exception:
        pass
_save_retrain_state()


def _run_retrain_worker(req_dict: dict):
    global _retrain_state
    base_dir = os.path.dirname(os.path.abspath(__file__))
    payload_path = os.path.join(base_dir, "retrain_payload.json")
    script_path = os.path.join(base_dir, "pipeline_manager.py")
    debug_log_path = os.path.join(base_dir, "retrain_debug.log")

    try:
        with open(payload_path, "w", encoding="utf-8") as pf:
            json.dump(req_dict, pf, ensure_ascii=False)

        env = os.environ.copy()
        env.setdefault("OMP_NUM_THREADS", "4")
        env.setdefault("MKL_NUM_THREADS", "4")
        env["PYTHONIOENCODING"] = "utf-8"

        proc = subprocess.Popen(
            [sys.executable, "-X", "faulthandler", script_path, "retrain", "--file", payload_path],
            cwd=base_dir,
            env=env,
            stdout=subprocess.PIPE,
            stderr=subprocess.PIPE,
            text=True,
            encoding="utf-8",
            errors="replace",
        )
        stdout, stderr = proc.communicate()

        try:
            with open(debug_log_path, "w", encoding="utf-8") as lf:
                lf.write(f"=== RETRAIN EXIT CODE: {proc.returncode} ===\n")
                lf.write("=== STDERR ===\n" + (stderr or "") + "\n")
                lf.write("=== STDOUT ===\n" + (stdout or "") + "\n")
        except Exception:
            pass

        if proc.returncode == 0:
            res = {}
            for line in reversed((stdout or "").strip().splitlines()):
                line = line.strip()
                if line.startswith("{"):
                    try:
                        res = json.loads(line)
                        break
                    except Exception:
                        pass

            _retrain_state["message"] = "Memuat ulang model terbaru ke layanan rekomendasi..."
            _save_retrain_state()
            model_manager.load_model()
            _retrain_state.update({
                "status": "completed",
                "finished_at": datetime.now().strftime("%H:%M:%S"),
                "total_dataset": res.get("total_dataset", _retrain_state.get("total_dataset", 0)),
                "val_accuracy": res.get("val_accuracy"),
                "val_f1": res.get("val_f1"),
                "error": None,
                "message": "Pelatihan ulang model selesai.",
            })
            _save_retrain_state()
            logger.info(f"Background retraining selesai: {res}")
        else:
            err_msg = None
            for line in reversed((stdout or "").strip().splitlines()):
                line = line.strip()
                if line.startswith("{"):
                    try:
                        parsed = json.loads(line)
                        if parsed.get("message"):
                            err_msg = parsed["message"]
                            break
                    except Exception:
                        pass
            if not err_msg:
                raw_lines = [
                    ln.strip() for ln in (stderr or stdout or "").splitlines()
                    if ln.strip() and "Loading weights:" not in ln and not ln.strip().startswith("[RETRAIN]")
                ]
                err_msg = (raw_lines[-1] if raw_lines else f"Exit code {proc.returncode} (lihat recsys/retrain_debug.log)")
            _retrain_state.update({
                "status": "failed",
                "finished_at": datetime.now().strftime("%H:%M:%S"),
                "error": err_msg,
                "message": f"Pelatihan ulang model gagal: {err_msg}",
            })
            _save_retrain_state()
            logger.error(f"Subprocess retraining gagal (code {proc.returncode}): {stderr or stdout}")
    except Exception as e:
        _retrain_state.update({
            "status": "failed",
            "finished_at": datetime.now().strftime("%H:%M:%S"),
            "error": str(e),
            "message": f"Pelatihan ulang model gagal: {e}",
        })
        _save_retrain_state()
        logger.error(f"Error during background retraining: {e}")
    finally:
        if os.path.exists(payload_path):
            try:
                os.remove(payload_path)
            except Exception:
                pass
        _retrain_lock.release()


@app.get("/retrain/status")
async def retrain_status():
    return _retrain_state


@app.post("/retrain")
def retrain(req: RetrainRequest):
    if not _retrain_lock.acquire(blocking=False):
        return {
            "status": "already_running",
            "message": "Proses pelatihan ulang model masih berjalan di latar belakang. Mohon tunggu hingga selesai.",
            "total_dataset": len(req.scholarships or []),
        }

    try:
        req_dict = req.model_dump()
        total = len(req.scholarships or [])
        _retrain_state.update({
            "status": "running",
            "started_at": datetime.now().strftime("%H:%M:%S"),
            "finished_at": None,
            "total_dataset": total,
            "val_accuracy": None,
            "val_f1": None,
            "error": None,
            "message": "Menyiapkan dataset untuk pelatihan ulang model...",
        })
        _save_retrain_state()
        worker = threading.Thread(target=_run_retrain_worker, args=(req_dict,), daemon=True)
        worker.start()
        return {
            "status": "background_started",
            "message": "Pelatihan ulang model telah dimulai di latar belakang.",
            "total_dataset": total,
        }
    except Exception as e:
        _retrain_lock.release()
        logger.error(f"Error starting retraining: {e}")
        raise HTTPException(status_code=400, detail=str(e))

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="127.0.0.1", port=8001)
