import pandas as pd
import re
import os
try:
    from google.colab import drive
    drive.mount('/content/drive', force_remount=True)
    IS_COLAB = True
except Exception:
    IS_COLAB = False

# ==============================================================================
# 1. SETUP PATH & LOAD DATA SISWA (LOCAL & GOOGLE DRIVE COMPATIBLE)
# ==============================================================================
CURRENT_DIR = os.path.dirname(os.path.abspath(__file__))
RECSYS_DIR = os.path.dirname(CURRENT_DIR)
LOCAL_DATA_DIR = os.path.join(os.path.dirname(RECSYS_DIR), "web", "database", "data")
if not os.path.exists(LOCAL_DATA_DIR):
    LOCAL_DATA_DIR = os.path.join(RECSYS_DIR, "data")

if IS_COLAB and os.path.exists("/content/drive/MyDrive/Laporan TA/data_siswa.csv"):
    INPUT_PATH = "/content/drive/MyDrive/Laporan TA/data_siswa.csv"
    OUTPUT_CLEAN_PATH = "/content/drive/MyDrive/Laporan TA/data_siswa_clean.csv"
else:
    INPUT_PATH = os.path.join(LOCAL_DATA_DIR, "data_siswa.csv")
    OUTPUT_CLEAN_PATH = os.path.join(LOCAL_DATA_DIR, "data_siswa_clean.csv")

if not os.path.exists(INPUT_PATH):
    if os.path.exists(OUTPUT_CLEAN_PATH):
        INPUT_PATH = OUTPUT_CLEAN_PATH
    else:
        raise FileNotFoundError(f"File {INPUT_PATH} tidak ditemukan. Pastikan data siswa sudah digenerate/diunggah terlebih dahulu.")

df = pd.read_csv(INPUT_PATH)
print(f"[i] Berhasil memuat {len(df)} data profil siswa dari CSV.")

# ==============================================================================
# 2. FUNGSI-FUNGSI PREPROCESSING
# ==============================================================================
def case_folding(text):
    if not isinstance(text, str):
        return ""
    return text.lower()

def clean_text(text):
    # Hapus URL/Link (jika ada input link portofolio/sertifikat)
    text = re.sub(r'http\S+|www\S+|https\S+', '', text, flags=re.MULTILINE)
    # Simpan hanya huruf (a-z) dan angka (0-9), ubah simbol/tanda baca jadi spasi
    text = re.sub(r'[^a-z0-9\s]', ' ', text)
    # Rapikan whitespace berlebih
    text = re.sub(r'\s+', ' ', text).strip()
    return text

def tokenize(text):
    return text.split()

# ==============================================================================
# 3. EKSEKUSI PIPELINE PREPROCESSING DATA SISWA
# ==============================================================================
print("\n[+] Memproses Preprocessing Teks Profil Siswa...")

# Gabungkan atribut profil siswa: prestasi, organisasi, dan peminatan
df['raw_text_siswa'] = (
    "prestasi " + df['prestasi_diraih'].fillna('') +
    " pengalaman organisasi " + df['pengalaman_organisasi'].fillna('') +
    " peminatan " + df['peminatan'].fillna('')
)

# Pipeline Cleaning
df['text_casefold'] = df['raw_text_siswa'].apply(case_folding)
df['text_clean'] = df['text_casefold'].apply(clean_text)
df['tokens'] = df['text_clean'].apply(tokenize)

# ==============================================================================
# 4. SIMPAN HASIL KE CSV
# ==============================================================================
os.makedirs(os.path.dirname(OUTPUT_CLEAN_PATH), exist_ok=True)

# Pilih kolom esensial identitas & hasil pembersihan teks
kolom_output = [
    'id_siswa', 'nama_lengkap', 'asal_pendidikan',
    'tipe_panjang_teks', 'target_ground_truth',
    'raw_text_siswa', 'text_clean', 'tokens'
]

# Ambil kolom yang tersedia di dataframe
kolom_tersedia = [col for col in kolom_output if col in df.columns]
clean_df_siswa = df[kolom_tersedia]

clean_df_siswa.to_csv(OUTPUT_CLEAN_PATH, index=False, encoding='utf-8-sig')

print("="*60)
print(f" [✓] PREPROCESSING DATA SISWA SELESAI!")
print(f" [✓] File Teks Bersih tersimpan di: '{OUTPUT_CLEAN_PATH}'")
print("="*60)
print("\nContoh Teks Bersih (Row 1):")
print(clean_df_siswa[['id_siswa', 'nama_lengkap', 'text_clean']].head(1).to_dict(orient='records'))