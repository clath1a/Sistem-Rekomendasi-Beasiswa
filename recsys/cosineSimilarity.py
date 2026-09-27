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
    OUTPUT_RANKING_PATH = "/content/drive/MyDrive/Laporan TA/hasil_rekomendasi_siswa.csv"
    CONFUSION_MATRIX_IMG_PATH = "/content/drive/MyDrive/Laporan TA/confusion_matrix_rekomendasi.png"
else:
    PATH_BEASISWA = os.path.join(LOCAL_DATA_DIR, "data_beasiswa_indobert_embedded.csv")
    PATH_SISWA = os.path.join(LOCAL_DATA_DIR, "data_siswa_indobert_embedded.csv")
    OUTPUT_RANKING_PATH = os.path.join(LOCAL_DATA_DIR, "hasil_rekomendasi_siswa.csv")
    CONFUSION_MATRIX_IMG_PATH = os.path.join(CURRENT_DIR, "confusion_matrix_rekomendasi.png")

df_beasiswa = pd.read_csv(PATH_BEASISWA)
df_siswa = pd.read_csv(PATH_SISWA)

# Deteksi otomatis nama kolom embedding yang tersimpan di CSV
col_beasiswa = 'embedding_vector' if 'embedding_vector' in df_beasiswa.columns else 'vector_l2_norm'
col_siswa = 'embedding_vector' if 'embedding_vector' in df_siswa.columns else 'vector_l2_norm'

# Bersihkan baris kosong berdasarkan kolom yang terdeteksi
df_beasiswa = df_beasiswa.dropna(subset=[col_beasiswa]).reset_index(drop=True)
df_siswa = df_siswa.dropna(subset=[col_siswa]).reset_index(drop=True)

print(f"[i] Berhasil memuat {len(df_beasiswa)} data beasiswa dan {len(df_siswa)} data siswa.")

# ==============================================================================
# 2. PARSE STRING VEKTOR MENJADI MATRIX NUMPY (768 DIMENSI)
# ==============================================================================
def parse_vector(vector_str):
    return np.fromstring(str(vector_str), sep=',')

print("\n[+] Mengonversi representasi vektor string ke matriks numerik...")
matrix_beasiswa = np.vstack(df_beasiswa[col_beasiswa].apply(parse_vector).values)
matrix_siswa = np.vstack(df_siswa[col_siswa].apply(parse_vector).values)

# Validasi dimensi vektor [CLS] 768 dimensi
assert matrix_beasiswa.shape[1] == 768, f"Dimensi beasiswa salah: {matrix_beasiswa.shape[1]}"
assert matrix_siswa.shape[1] == 768, f"Dimensi siswa salah: {matrix_siswa.shape[1]}"

print(f"    -> Dimensi Matriks Beasiswa : {matrix_beasiswa.shape}")
print(f"    -> Dimensi Matriks Siswa    : {matrix_siswa.shape}")

# ==============================================================================
# 3. PERHITUNGAN COSINE SIMILARITY & PENGUKURAN WAKTU KOMPUTASI
# ==============================================================================
print("\n[+] Menghitung Cosine Similarity...")
start_time = time.time()

# Matriks kemiripan berukuran (N_siswa x M_beasiswa)
sim_matrix = cosine_similarity(matrix_siswa, matrix_beasiswa)

execution_time = time.time() - start_time
print(f" [✓] Perhitungan similarity selesai dalam: {execution_time:.4f} detik")

# ==============================================================================
# 4. RANKING TOP-N REKOMENDASI & PERHITUNGAN HIT RATE
# ==============================================================================
TOP_N = 3  # Mengambil 3 rekomendasi teratas
hasil_rekomendasi = []
y_true = []
y_pred_top1 = []
top3_hits = 0

for idx_siswa, row_siswa in df_siswa.iterrows():
    skor_siswa = sim_matrix[idx_siswa]

    # Urutkan beasiswa dari skor kemiripan tertinggi ke terendah
    top_indices = np.argsort(skor_siswa)[::-1][:TOP_N]

    top_1_idx = top_indices[0]
    top_1_beasiswa = df_beasiswa.iloc[top_1_idx]

    # Ambil ground truth target kategori siswa
    true_kategori = row_siswa.get('target_ground_truth', row_siswa.get('kategori', '-'))
    pred_top1 = top_1_beasiswa['kategori']

    y_true.append(true_kategori)
    y_pred_top1.append(pred_top1)

    # Validasi Hit Rate @ Top-3: Apakah kategori target ada di salah satu rekomendasi Top-3
    top3_kategori_list = [df_beasiswa.iloc[idx]['kategori'] for idx in top_indices]
    if true_kategori in top3_kategori_list:
        top3_hits += 1

    # Simpan detail ranking per siswa
    for rank, beasiswa_idx in enumerate(top_indices, 1):
        b_item = df_beasiswa.iloc[beasiswa_idx]
        hasil_rekomendasi.append({
            'id_siswa': row_siswa.get('id_siswa', idx_siswa + 1),
            'nama_siswa': row_siswa.get('nama_lengkap', f"Siswa {idx_siswa + 1}"),
            'ground_truth': true_kategori,
            'rank': rank,
            'rekomendasi_beasiswa': b_item.get('judul', b_item.get('nama_beasiswa', '-')),
            'kategori_beasiswa': b_item['kategori'],
            'cosine_similarity_score': round(float(skor_siswa[beasiswa_idx]), 4),
            'url_beasiswa': b_item.get('url', b_item.get('link_pendaftaran', '-'))
        })

df_hasil = pd.DataFrame(hasil_rekomendasi)
df_hasil.to_csv(OUTPUT_RANKING_PATH, index=False, encoding='utf-8-sig')
print(f" [✓] File hasil perankingan rekomendasi tersimpan di: '{OUTPUT_RANKING_PATH}'")

# ==============================================================================
# 5. EVALUASI METRIK SISTEM REKOMENDASI (TOP-1 EVALUATION)
# ==============================================================================
print("\n" + "="*60)
print("              HASIL EVALUASI SISTEM REKOMENDASI              ")
print("="*60)

labels = sorted(list(set(y_true)))
cm = confusion_matrix(y_true, y_pred_top1, labels=labels)

# Cetak Classification Report di Terminal
report = classification_report(y_true, y_pred_top1, labels=labels, zero_division=0, digits=4)
print("\n--- CLASSIFICATION REPORT (TOP-1) ---")
print(report)

acc_top1 = accuracy_score(y_true, y_pred_top1) * 100
hit_rate_top3 = (top3_hits / len(df_siswa)) * 100

print("--- RINGKASAN METRIK AKHIR ---")
print(f"Top-1 Accuracy            : {acc_top1:.2f}%")
print(f"Hit Rate @ Top-3          : {hit_rate_top3:.2f}% ({top3_hits}/{len(df_siswa)} profil relevan)")
print(f"Total Waktu Komputasi     : {execution_time:.4f} detik")
print(f"Rata-rata Waktu per Siswa : {(execution_time/len(df_siswa)):.6f} detik")
print("="*60)

# ==============================================================================
# 6. PLOT CONFUSION MATRIX HANYA DENGAN MATPLOTLIB & SEABORN
# ==============================================================================
plt.figure(figsize=(6, 5))
sns.heatmap(
    cm,
    annot=True,
    fmt='d',
    cmap='Blues',
    xticklabels=labels,
    yticklabels=labels,
    cbar=True,
    annot_kws={"size": 13, "weight": "bold"}
)

plt.title('Confusion Matrix Rekomendasi Top-1 (Cosine Similarity)', fontsize=12, fontweight='bold', pad=15)
plt.xlabel('Prediksi Kategori Rekomendasi', fontsize=10, labelpad=10)
plt.ylabel('Aktual Kategori Profil Siswa', fontsize=10, labelpad=10)
plt.tight_layout()

# Simpan visualisasi gambar untuk lampiran Bab Laporan Tugas Akhir
plt.savefig(CONFUSION_MATRIX_IMG_PATH, dpi=300)
print(f"\n[✓] Gambar Confusion Matrix tersimpan di: '{CONFUSION_MATRIX_IMG_PATH}'")

# Tampilkan grafik
plt.show()