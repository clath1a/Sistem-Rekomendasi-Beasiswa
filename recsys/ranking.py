import os
import time
import numpy as np
import pandas as pd
import matplotlib.pyplot as plt
import seaborn as sns
try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# ==============================================================================
# 1. SETUP PATH & LOAD DATA EMBEDDING (LOCAL & GOOGLE DRIVE COMPATIBLE)
# ==============================================================================
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
LOCAL_DATA_DIR = os.path.join(os.path.dirname(CURRENT_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = CURRENT_DIR

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/data_beasiswa_indobert_embedded.csv"):
    PATH_BEASISWA = "/content/drive/MyDrive/Laporan TA/data_beasiswa_indobert_embedded.csv"
    PATH_SISWA = "/content/drive/MyDrive/Laporan TA/data_siswa_indobert_embedded.csv"
    OUTPUT_RANKING_PATH = "/content/drive/MyDrive/Laporan TA/hasil_ranking_rekomendasi.csv"
    CONFUSION_MATRIX_IMG_PATH = "/content/drive/MyDrive/Laporan TA/confusion_matrix_rekomendasi.png"
else:
    PATH_BEASISWA = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_indobert_embedded.csv")
    PATH_SISWA = os.path.join(LOCAL_DATA_DIR, "data_siswa_indobert_embedded.csv")
    OUTPUT_RANKING_PATH = os.path.join(LOCAL_DATA_DIR, "hasil_ranking_rekomendasi.csv")
    CONFUSION_MATRIX_IMG_PATH = os.path.join(CURRENT_DIR, "confusion_matrix_rekomendasi.png")

df_beasiswa = pd.read_csv(PATH_BEASISWA)
df_siswa = pd.read_csv(PATH_SISWA)

# Deteksi otomatis nama kolom vektor yang tersedia
def get_embedding_col(df, name):
    for candidate in ['embedding_vector', 'vector_l2_norm', 'vector']:
        if candidate in df.columns:
            return candidate
    raise KeyError(f"Tidak ditemukan kolom vektor pada data {name}. Kolom yang ada: {list(df.columns)}")

col_beasiswa = get_embedding_col(df_beasiswa, "beasiswa")
col_siswa = get_embedding_col(df_siswa, "siswa")

print(f"[i] Kolom vektor terdeteksi -> Beasiswa: '{col_beasiswa}', Siswa: '{col_siswa}'")

df_beasiswa = df_beasiswa.dropna(subset=[col_beasiswa]).reset_index(drop=True)
df_siswa = df_siswa.dropna(subset=[col_siswa]).reset_index(drop=True)

print(f"[i] Berhasil memuat {len(df_beasiswa)} data beasiswa dan {len(df_siswa)} data siswa.")

# ==============================================================================
# 2. PARSE VEKTOR MENJADI MATRIKS NUMPY (768 DIMENSI)
# ==============================================================================
def parse_vector(vector_str):
    return np.fromstring(str(vector_str), sep=',')

matrix_beasiswa = np.vstack(df_beasiswa[col_beasiswa].apply(parse_vector).values)
matrix_siswa = np.vstack(df_siswa[col_siswa].apply(parse_vector).values)

assert matrix_beasiswa.shape[1] == 768, f"Dimensi beasiswa keliru: {matrix_beasiswa.shape[1]}"
assert matrix_siswa.shape[1] == 768, f"Dimensi siswa keliru: {matrix_siswa.shape[1]}"

print(f"    -> Matriks Beasiswa siap : {matrix_beasiswa.shape}")
print(f"    -> Matriks Siswa siap    : {matrix_siswa.shape}")

# 3. PERHITUNGAN COSINE SIMILARITY MURNI (PERSAMAAN 2.1 BAB 2)
print("[+] Menghitung Cosine Similarity...")
start_time = time.time()

# cosine_similarity otomatis menghitung dot product dibagi norma vektor (Persamaan 2.1)
sim_matrix = cosine_similarity(matrix_siswa, matrix_beasiswa)
execution_time = time.time() - start_time
print(f" [✓] Perhitungan similarity selesai dalam: {execution_time:.4f} detik.")

# 4. PEMERINGKATAN (TOP-N REKOMENDASI)
TOP_N = 5
hasil_ranking = []
y_true = []
y_pred_top1 = []
top3_hits = 0

for idx_siswa, row_siswa in df_siswa.iterrows():
    skor_siswa = sim_matrix[idx_siswa]
    top_indices = np.argsort(skor_siswa)[::-1][:TOP_N]

    target_user = row_siswa.get('target_ground_truth', row_siswa.get('kategori', '-'))
    top_1_beasiswa = df_beasiswa.iloc[top_indices[0]]

    y_true.append(target_user)
    y_pred_top1.append(top_1_beasiswa['kategori'])

    top3_kategori = [df_beasiswa.iloc[idx]['kategori'] for idx in top_indices[:3]]
    if target_user in top3_kategori:
        top3_hits += 1

    for rank, beasiswa_idx in enumerate(top_indices, 1):
        b_item = df_beasiswa.iloc[beasiswa_idx]
        kat_beasiswa = b_item.get('kategori', '-')
        is_relevant = "Ya" if (target_user != '-' and target_user == kat_beasiswa) else "Tidak"

        hasil_ranking.append({
            'id_siswa': row_siswa.get('id_siswa', idx_siswa + 1),
            'nama_siswa': row_siswa.get('nama_lengkap', f"Siswa {idx_siswa + 1}"),
            'target_kategori_siswa': target_user,
            'rank': rank,
            'nama_beasiswa': b_item.get('judul', b_item.get('nama_beasiswa', '-')),
            'kategori_beasiswa': kat_beasiswa,
            'similarity_score': round(float(skor_siswa[beasiswa_idx]), 4),
            'status_relevan': is_relevant
        })

# Simpan hasil pemeringkatan
df_ranking = pd.DataFrame(hasil_ranking)
df_ranking.to_csv(OUTPUT_RANKING_PATH, index=False, encoding='utf-8-sig')

# 5. METRIK EVALUASI REKOMENDASI
labels = sorted(list(set(y_true)))
cm = confusion_matrix(y_true, y_pred_top1, labels=labels)

acc_top1 = accuracy_score(y_true, y_pred_top1) * 100
hit_rate_top3 = (top3_hits / len(df_siswa)) * 100

print("\n" + "="*70)
print("HASIL EVALUASI SISTEM REKOMENDASI (MURNI INDOBERT + COSINE)")
print("="*70)
print(classification_report(y_true, y_pred_top1, labels=labels, digits=4))
print(f"Top-1 Accuracy   : {acc_top1:.2f}%")
print(f"Hit Rate @ Top-3 : {hit_rate_top3:.2f}% ({top3_hits}/{len(df_siswa)} siswa)")
print(f"Waktu Komputasi  : {execution_time:.4f} detik")
print("="*70)

# 6. VISUALISASI CONFUSION MATRIX DENGAN MATPLOTLIB
plt.figure(figsize=(6, 5))
sns.heatmap(cm, annot=True, fmt='d', cmap='Blues', xticklabels=labels, yticklabels=labels,
            annot_kws={"size": 13, "weight": "bold"})
plt.title('Confusion Matrix Top-1 (IndoBERT + Cosine)', fontsize=12, fontweight='bold', pad=12)
plt.xlabel('Prediksi Kategori Rekomendasi')
plt.ylabel('Aktual Kategori Profil Siswa')
plt.tight_layout()
plt.savefig(CONFUSION_MATRIX_IMG_PATH, dpi=300)
plt.show()