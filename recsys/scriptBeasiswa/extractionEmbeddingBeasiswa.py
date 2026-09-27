import os
import time
import numpy as np
import pandas as pd
import torch
try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# ==============================================================================
# 1. SETUP PATH & LOAD DATA (LOCAL & GOOGLE DRIVE COMPATIBLE)
# ==============================================================================
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
RECSYS_DIR = os.path.dirname(CURRENT_DIR)
LOCAL_DATA_DIR = os.path.join(os.path.dirname(RECSYS_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(RECSYS_DIR, "data")
LOCAL_MODEL_DIR = os.path.join(RECSYS_DIR, "models", "best_indobert_scholarship")

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"):
    INPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_beasiswa_clean.csv"
    OUTPUT_CSV_PATH = "/content/drive/MyDrive/Laporan TA/data_beasiswa_indobert_embedded.csv"
    OUTPUT_NUMPY_PATH = "/content/drive/MyDrive/Laporan TA/matriks_vektor_beasiswa.npy"
    TUNED_MODEL_PATH = "/content/drive/MyDrive/Laporan TA/best_indobert_scholarship"
else:
    INPUT_CLEAN_PATH = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_clean.csv")
    OUTPUT_CSV_PATH = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_indobert_embedded.csv")
    OUTPUT_NUMPY_PATH = os.path.join(LOCAL_DATA_DIR, "matriks_vektor_beasiswa.npy")
    TUNED_MODEL_PATH = LOCAL_MODEL_DIR

if not os.path.exists(INPUT_CLEAN_PATH):
    raise FileNotFoundError(f"File {INPUT_CLEAN_PATH} tidak ditemukan.")
if not os.path.exists(TUNED_MODEL_PATH):
    # Fallback jika model fine tuning belum ada di path lokal
    TUNED_MODEL_PATH = "indobenchmark/indobert-base-p1"

df = pd.read_csv(INPUT_CLEAN_PATH).dropna(subset=['text_clean']).reset_index(drop=True)
print(f"[i] Berhasil memuat {len(df)} data bersih beasiswa.")

# ==============================================================================
# 2. MEMUAT ENCODER INDOBERT (STANDAR HUGGING FACE AUTOMODEL)
# ==============================================================================
print(f"\n[+] Memuat Base Transformer dari: {TUNED_MODEL_PATH}")
tokenizer = AutoTokenizer.from_pretrained(TUNED_MODEL_PATH)

# Memuat encoder representasi semantik secara langsung
base_model = AutoModel.from_pretrained(TUNED_MODEL_PATH)
device = torch.device("cuda" if torch.cuda.is_available() else "cpu")
base_model.to(device)
base_model.eval()

print(f"[✓] Model aktif pada device: {device}")

# ==============================================================================
# 3. EKSTRAKSI VEKTOR TOKEN [CLS] + NORMALISASI L2 (BATCH PROCESSING)
# ==============================================================================
def extract_cls_embeddings(texts, batch_size=16):
    all_embeddings = []
    text_list = list(texts)

    with torch.no_grad():
        for i in range(0, len(text_list), batch_size):
            batch_texts = text_list[i:i + batch_size]
            inputs = tokenizer(
                batch_texts,
                return_tensors="pt",
                truncation=True,
                max_length=512,
                padding=True
            ).to(device)

            outputs = base_model(**inputs)
            # Ekstraksi Token [CLS] (indeks ke-0) berdimensi 768
            cls_repr = outputs.last_hidden_state[:, 0, :].cpu().numpy()

            # Normalisasi L2 per baris: v = v / ||v||_2
            norms = np.linalg.norm(cls_repr, axis=1, keepdims=True)
            norms[norms == 0] = 1.0
            cls_normalized = cls_repr / norms

            all_embeddings.append(cls_normalized)

    return np.vstack(all_embeddings)

print("\n[+] Memulai ekstraksi representasi semantik [CLS] Token...")
start_time = time.time()
matrix_embeddings = extract_cls_embeddings(df['text_clean'], batch_size=16)
total_duration = time.time() - start_time

# Validasi dimensi
assert matrix_embeddings.shape == (len(df), 768), "Bentuk matriks tidak sesuai 768 dimensi!"

# ==============================================================================
# 4. PENYIMPANAN DATA (STANDAR GANDA: NUMPY BINARY & CSV METADATA)
# ==============================================================================
os.makedirs(os.path.dirname(OUTPUT_CSV_PATH), exist_ok=True)

# Simpan matriks numerik presisi tinggi ke file binary .npy
np.save(OUTPUT_NUMPY_PATH, matrix_embeddings)

# Simpan representasi string pada dataframe metadata untuk inspeksi dokumen
df['vector_l2_norm'] = [",".join(f"{val:.6f}" for val in row) for row in matrix_embeddings]
df.to_csv(OUTPUT_CSV_PATH, index=False, encoding='utf-8-sig')

# ==============================================================================
# 5. RINGKASAN VERIFIKASI EKSTRAKSI (UNTUK BAB 4 & PEMBAHASAN SIDANG)
# ==============================================================================
# Uji konsistensi normalisasi L2 (panjang vektor harus sama dengan 1.0)
sample_norms = np.linalg.norm(matrix_embeddings, axis=1)
is_all_unit_length = np.allclose(sample_norms, 1.0, atol=1e-5)

# Uji diversitas semantik: Hitung Cosine Similarity internal antarsampel
sample_sim_matrix = cosine_similarity(matrix_embeddings[:min(5, len(df))])

print("\n" + "="*75)
print("RINGKASAN EKSTRAKSI VEKTOR EMBEDDING INDOBERT (BAB 4)")
print("="*75)
print(f"Total Dokumen Diproses     : {matrix_embeddings.shape[0]} teks")
print(f"Dimensi Vektor Semantik    : {matrix_embeddings.shape[1]} fitur ([CLS])")
print(f"Waktu Komputasi            : {total_duration:.2f} detik ({(total_duration/len(df)):.4f}s / teks)")
print(f"Status Normalisasi L2      : {'TERVERIFIKASI (||v|| = 1.0)' if is_all_unit_length else 'GAGAL'}")
print(f"Penyimpanan Binary Numpy   : {OUTPUT_NUMPY_PATH}")
print(f"Penyimpanan Metadata CSV   : {OUTPUT_CSV_PATH}")
print("="*75)

print("\n[+] Sampel Matriks Cosine Similarity (5 Dokumen Pertama):")
sim_sample_df = pd.DataFrame(
    np.round(sample_sim_matrix, 4),
    index=[f"Dokumen {i+1}" for i in range(len(sample_sim_matrix))],
    columns=[f"Dokumen {i+1}" for i in range(len(sample_sim_matrix))]
)
print(sim_sample_df.to_string())
print("="*75)