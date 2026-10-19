import os
import re
import logging
from typing import List, Optional
import numpy as np
import torch
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field
from transformers import AutoTokenizer, AutoModelForSequenceClassification, AutoModel
from sklearn.metrics.pairwise import cosine_similarity

# Configure logging
logging.basicConfig(level=logging.INFO, format="%(asctime)s - %(levelname)s - %(message)s")
logger = logging.getLogger("recsys-indobert")

app = FastAPI(
    title="Scholarship Recommendation Engine (Fine-Tuned IndoBERT)",
    description="API Inferensi Rekomendasi Beasiswa menggunakan model IndoBERT hasil Fine-Tuning dan Cosine Similarity.",
    version="2.0.0"
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# Direktori Model Fine-Tuning Lokal
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
DEFAULT_MODEL_DIR = os.path.join(CURRENT_DIR, "models", "best_indobert_scholarship")
MODEL_PATH = os.getenv("MODEL_PATH", DEFAULT_MODEL_DIR)

# Preprocessing Text Sesuai Metodologi Skripsi / Colab
def clean_text(text: str) -> str:
    if not isinstance(text, str):
        return ""
    text = text.lower()
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    text = re.sub(r'[^a-z0-9\s]', ' ', text)
    text = re.sub(r'\s+', ' ', text).strip()
    return text

class IndoBERTModelManager:
    """Manajer Model IndoBERT Hasil Fine-Tuning"""
    def __init__(self, model_path: str):
        self.model_path = model_path
        self.tokenizer = None
        self.base_model = None
        self.device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
        self.is_loaded = False

    def load_model(self):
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
            logger.info("Model Fine-Tuned IndoBERT BERHASIL dimuat.")
        except Exception as e:
            logger.error(f"Gagal memuat model dari {self.model_path}: {e}")
            logger.warning("Mencoba memuat base model default HuggingFace 'indobenchmark/indobert-base-p1'...")
            try:
                self.tokenizer = AutoTokenizer.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model = AutoModel.from_pretrained("indobenchmark/indobert-base-p1")
                self.base_model.to(self.device)
                self.base_model.eval()
                self.is_loaded = True
                logger.info("Base IndoBERT berhasil dimuat sebagai fallback.")
            except Exception as e2:
                logger.critical(f"Gagal memuat fallback model: {e2}")
                self.is_loaded = False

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

model_manager = IndoBERTModelManager(MODEL_PATH)

@app.on_event("startup")
async def on_startup():
    model_manager.load_model()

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

class HealthResponse(BaseModel):
    status: str
    model_path: str
    is_model_loaded: bool
    device: str

@app.get("/", response_model=HealthResponse)
def root():
    return HealthResponse(
        status="running",
        model_path=MODEL_PATH,
        is_model_loaded=model_manager.is_loaded,
        device=str(model_manager.device)
    )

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

