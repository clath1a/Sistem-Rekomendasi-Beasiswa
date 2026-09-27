import os
import pandas as pd
import torch
import numpy as np
try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# ==============================================================================
# 1. SETUP PATH & LOAD DATA SISWA CLEAN (LOCAL & GOOGLE DRIVE COMPATIBLE)
# ==============================================================================
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
RECSYS_DIR = os.path.dirname(CURRENT_DIR)
LOCAL_DATA_DIR = os.path.join(os.path.dirname(RECSYS_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(RECSYS_DIR, "data")
LOCAL_MODEL_DIR = os.path.join(RECSYS_DIR, "models", "best_indobert_scholarship")

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/data_siswa_clean.csv"):
    INPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_siswa_clean.csv"
    OUTPUT_EMBEDDING_PATH = "/content/drive/MyDrive/Laporan TA/data_siswa_indobert_embedded.csv"
    TUNED_MODEL_PATH = "/content/drive/MyDrive/Laporan TA/best_indobert_scholarship"
else:
    INPUT_CLEAN_PATH = os.path.join(LOCAL_DATA_DIR, "data_siswa_clean.csv")
    OUTPUT_EMBEDDING_PATH = os.path.join(LOCAL_DATA_DIR, "data_siswa_indobert_embedded.csv")
    TUNED_MODEL_PATH = LOCAL_MODEL_DIR

if not os.path.exists(INPUT_CLEAN_PATH):
    raise FileNotFoundError(f"File {INPUT_CLEAN_PATH} tidak ditemukan. Jalankan script Preprocessing Data Siswa terlebih dahulu.")

if not os.path.exists(TUNED_MODEL_PATH):
    TUNED_MODEL_PATH = "indobenchmark/indobert-base-p1"

df = pd.read_csv(INPUT_CLEAN_PATH)
df = df.dropna(subset=['text_clean']).reset_index(drop=True)
print(f"[i] Berhasil memuat {len(df)} data profil siswa bersih dari CSV.")

# ==============================================================================
# 2. LOAD BEST MODEL HASIL FINE-TUNING (ARISTEKTUR CLASSIFICATION -> BERT BASE)
# ==============================================================================
print(f"\n[+] Memuat Best Model IndoBERT dari: {TUNED_MODEL_PATH}...")

tokenizer = AutoTokenizer.from_pretrained(TUNED_MODEL_PATH)
classification_model = AutoModelForSequenceClassification.from_pretrained(TUNED_MODEL_PATH)
indobert_base = classification_model.bert

device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
indobert_base.to(device)
indobert_base.eval()

print(f"[✓] Model berhasil dimuat pada device: {device}")
print(f"    - Hidden Dropout Prob Terpilih : {classification_model.config.hidden_dropout_prob}")
print(f"    - Attention Dropout Prob Terpilih: {classification_model.config.attention_probs_dropout_prob}")

def get_indobert_embedding(text):
    if not isinstance(text, str) or not text.strip():
        return ""

    inputs = tokenizer(
        text,
        return_tensors="pt",
        truncation=True,
        max_length=512,
        padding='max_length'
    )
    inputs = {k: v.to(device) for k, v in inputs.items()}

    with torch.no_grad():
        outputs = indobert_base(**inputs)

    # Ekstraksi Token [CLS] (Indeks ke-0) sesuai dokumen Bab 2 & Proposal (768 Dimensi)
    cls_embedding = outputs.last_hidden_state[:, 0, :].squeeze(0).cpu().numpy()

    # Validasi dimensi
    assert len(cls_embedding) == 768, f"Dimensi tidak sesuai: {len(cls_embedding)}"

    # Normalisasi L2 pada vektor [CLS] agar seimbang saat dihitung Cosine Similarity
    norm = np.linalg.norm(cls_embedding)
    if norm > 0:
        cls_embedding = cls_embedding / norm

    return ",".join(map(str, cls_embedding))

# ==============================================================================
# 3. EKSEKUSI INDOBERT EMBEDDING UNTUK PROFIL SISWA
# ==============================================================================
print("\n[+] Mengubah teks profil siswa menjadi Vektor Embedding IndoBERT ([CLS] Token)...")
indobert_vectors = []

for idx, text in enumerate(df['text_clean'], 1):
    vector_str = get_indobert_embedding(text)
    indobert_vectors.append(vector_str)

    if idx % 10 == 0 or idx == len(df):
        nama = df.loc[idx-1, 'nama_lengkap'] if 'nama_lengkap' in df.columns else f"Siswa {idx}"
        print(f"       -> Profil [{idx}/{len(df)}] ({nama}) berhasil di-embed.")

df['embedding_vector'] = indobert_vectors

# ==============================================================================
# 4. SIMPAN HASIL VEKTOR EMBEDDING
# ==============================================================================
os.makedirs(os.path.dirname(OUTPUT_EMBEDDING_PATH), exist_ok=True)
df.to_csv(OUTPUT_EMBEDDING_PATH, index=False, encoding='utf-8-sig')

print("\n" + "="*60)
print(" [✓] INDOBERT EMBEDDING DATA SISWA SELESAI!")
print(f" [✓] File Vektor Profil Siswa tersimpan di: '{OUTPUT_EMBEDDING_PATH}'")
print(f" [✓] Total profil siswa siap dicocokkan (Cosine Similarity): {len(df)}")
print("="*60)