import os
import random
import pandas as pd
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

if IS_COLAB:
    OUTPUT_PATH = "/content/drive/MyDrive/Laporan TA/data_siswa.csv"
else:
    OUTPUT_PATH = os.path.join(LOCAL_DATA_DIR, "data_siswa.csv")

os.makedirs(os.path.dirname(OUTPUT_PATH), exist_ok=True)

random.seed(42)

# Pool data komponen
nama_depan = [
    "Budi", "Siti", "Andi", "Rina", "Dimas", "Dewi", "Fajar", "Larasati", "Rizky", "Nadia",
    "Bayu", "Putri", "Aditya", "Maya", "Eko", "Tari", "Hendra", "Ayu", "Gilang", "Zahra",
    "Bagus", "Intan", "Fikri", "Tiara", "Wahyu", "Anisa", "Rian", "Dinda", "Arif", "Mega"
]

nama_belakang = [
    "Santoso", "Nurhaliza", "Pratama", "Anggraini", "Saputra", "Kusuma", "Hidayat", "Putri",
    "Wijaya", "Utami", "Setiawan", "Lestari", "Ramadhan", "Safitri", "Permana", "Wulandari",
    "Kurniawan", "Puspita", "Maulana", "Sari"
]

asal_sekolah = [
    "SMA Negeri 1 Surabaya", "SMA Negeri 5 Surabaya", "SMA Negeri 2 Jakarta",
    "SMAK St. Louis 1 Surabaya", "SMAK Untung Suropati Sidoarjo", "SMAN 3 Malang",
    "SMK Negeri 1 Surabaya", "SMA Negeri 8 Jakarta", "SMK Telkom Malang", "SMA Al-Hikmah Surabaya"
]

# Variasi Prestasi Akademik (Diperkaya konteksnya)
prestasi_akademik_panjang = [
    "Peraih medali emas Olimpiade Sains Nasional OSN bidang Informatika tingkat Nasional tahun 2025, peraih perak International Mathematics Olympiad regional, serta aktif menulis artikel ilmiah remaja.",
    "Peraih medali emas Olimpiade Fisika tingkat Nasional, finalis Lomba Karya Tulis Ilmiah LKTI Nasional di ITB, dan juara 1 lomba debat bahasa inggris tingkat provinsi.",
    "Juara 1 National Data Science Hackathon 2025, juara 2 kompetisi desain UI UX tingkat universitas, serta memiliki sertifikasi kompetensi pemrograman Python dari lembaga terakreditasi."
]

prestasi_akademik_sedang = [
    "Juara 2 lomba cerdas cermat sains terapan tingkat provinsi, finalis olimpiade astronomi, serta konsisten meraih peringkat 1 paralel di sekolah.",
    "Finalis lomba debat bahasa inggris tingkat provinsi, peraih skor TOEFL institusional 580, dan juara 2 kompetisi pidato akademik.",
    "Juara 3 Olimpiade Matematika dan Kimia tingkat kota/kabupaten serta memiliki piagam penghargaan siswa berprestasi bidang akademik."
]

prestasi_akademik_pendek = [
    "Juara 1 kompetisi olimpiade sains dan komputer tingkat kota.",
    "Finalis cerdas cermat bidang biologi dan sains tingkat SMA se-derajat.",
    "Meraih peringkat 3 besar paralel akademik secara konsisten di sekolah.",
    "Pemenang kompetisi karya ilmiah remaja bidang teknologi terapan tingkat daerah."
]

# Variasi Ekonomi / Bantuan Biaya (Diberi konteks kebutuhan finansial yang tegas)
prestasi_ekonomi_panjang = [
    "Berasal dari keluarga kurang mampu pemegang aktif Kartu Indonesia Pintar KIP Kuliah dan terdaftar di DTKS Kemensos, ayah bekerja sebagai buruh tani harian lepas, bertekad melanjutkan kuliah jenjang S1 dengan beasiswa bantuan finansial penuh.",
    "Berasal dari keluarga prasejahtera daerah tertinggal, orang tua tidak memiliki pekerjaan tetap dan memiliki Surat Keterangan Tidak Mampu SKTM resmi kelurahan, membutuhkan dukungan bantuan biaya hidup pendidikan tinggi.",
    "Penerima bantuan Program Indonesia Pintar PIP tingkat SMA, kondisi ekonomi keluarga terdampak musibah finansial, ayah telah wafat dan ibu berdagang kecil-kecilan, sangat memerlukan beasiswa penuh untuk menempuh kuliah."
]

prestasi_ekonomi_sedang = [
    "Pemegang resmi Kartu Indonesia Pintar KIP, kondisi ekonomi orang tua berpenghasilan rendah di bawah UMR daerah, membutuhkan beasiswa subsidi biaya kuliah.",
    "Keluarga prasejahtera dengan kepemilikan Surat Keterangan Tidak Mampu SKTM resmi desa, terkendala biaya masuk perguruan tinggi.",
    "Siswa dari keluarga ekonomi lemah golongan menengah ke bawah yang berkeinginan kuat kuliah lewat jalur beasiswa bantuan biaya pendidikan."
]

prestasi_ekonomi_pendek = [
    "Penerima bantuan pendidikan PIP dan pemegang Kartu Indonesia Pintar KIP dengan kondisi ekonomi prasejahtera.",
    "Berasal dari keluarga kurang mampu dengan kepemilikan surat keterangan tidak mampu SKTM resmi.",
    "Tergolong keluarga berpenghasilan rendah di bawah UMR yang membutuhkan bantuan keringanan UKT kuliah.",
    "Keluarga kurang mampu secara finansial dengan tanggungan keluarga banyak dan penghasilan tidak menentu."
]

# Variasi Organisasi
org_panjang = [
    "Ketua OSIS memimpin 45 pengurus dan mengelola program kerja regional, koordinator komunitas literasi sains anak jalanan.",
    "Koordinator divisi IT dan publikasi festival seni SMA, sekretaris pramuka penegak, serta relawan aktif Palang Merah Remaja.",
    "Ketua klub robotika dan sains terapan SMA, memimpin delegasi sekolah dalam kompetisi teknologi dan pameran karya ilmiah."
]
org_sedang = [
    "Sekretaris OSIS dan pengurus aktif ekstrakurikuler English Club sekolah.",
    "Anggota divisi publikasi dan dokumentasi pada kepanitiaan pentas seni tahunan.",
    "Relawan komunitas mengajar dan pengurus aktif bidang kerohanian sekolah."
]
org_pendek = [
    "Anggota aktif ekstrakurikuler Pramuka dan kepanduan sekolah.",
    "Anggota klub komputer dan pecinta teknologi digital SMA.",
    "Pengurus karang taruna unit kepemudaan tingkat desa.",
    "Anggota ekstrakurikuler karya ilmiah remaja dan jurnalistik sekolah."
]

# Variasi Peminatan
minat_list = [
    "Informatika dan Rekayasa Kecerdasan Buatan Data Science",
    "Teknik Komputer dan Keamanan Siber Jaringan",
    "Sistem Informasi Bisnis dan Manajemen Proyek Digital",
    "Hubungan Internasional dan Komunikasi Publik",
    "Manajemen Bisnis Keuangan dan Kewirausahaan",
    "Teknologi Pangan dan Agribisnis Berkelanjutan",
    "Hukum Bisnis dan Kebijakan Publik",
    "Teknik Elektro dan Sistem Kendali Otomasi"
]

# Generate 100 Data Siswa (50 Prestasi, 50 Ekonomi)
TOTAL_DATA = 100
data_dummy = []

for i in range(1, TOTAL_DATA + 1):
    nama = f"{random.choice(nama_depan)} {random.choice(nama_belakang)}"
    sekolah = random.choice(asal_sekolah)
    peminatan = random.choice(minat_list)

    # 50 Siswa Pertama -> Target Prestasi
    if i <= 50:
        target_kategori = "Beasiswa Prestasi"
        if i <= 15:
            prestasi = random.choice(prestasi_akademik_pendek)
            organisasi = random.choice(org_pendek)
            tipe_panjang = "Pendek"
        elif i <= 35:
            prestasi = random.choice(prestasi_akademik_sedang)
            organisasi = random.choice(org_sedang)
            tipe_panjang = "Sedang"
        else:
            prestasi = random.choice(prestasi_akademik_panjang)
            organisasi = random.choice(org_panjang)
            tipe_panjang = "Panjang"
    # 50 Siswa Berikutnya -> Target Ekonomi
    else:
        target_kategori = "Beasiswa Ekonomi"
        if i <= 65:
            prestasi = random.choice(prestasi_ekonomi_pendek)
            organisasi = random.choice(org_pendek)
            tipe_panjang = "Pendek"
        elif i <= 85:
            prestasi = random.choice(prestasi_ekonomi_sedang)
            organisasi = random.choice(org_sedang)
            tipe_panjang = "Sedang"
        else:
            prestasi = random.choice(prestasi_ekonomi_panjang)
            organisasi = random.choice(org_panjang)
            tipe_panjang = "Panjang"

    # Format penggabungan teks profil sesuai Bab 2 Landasan Teori
    text_profile_combined = f"prestasi {prestasi} pengalaman organisasi {organisasi} peminatan pada {peminatan}"

    data_dummy.append({
        "id_siswa": i,
        "nama_lengkap": nama,
        "pendidikan_terakhir": "SMA/SMK Sederajat",
        "asal_pendidikan": sekolah,
        "prestasi_diraih": prestasi,
        "pengalaman_organisasi": organisasi,
        "peminatan": peminatan,
        "tipe_panjang_teks": tipe_panjang,
        "target_ground_truth": target_kategori,
        "text_profile_combined": text_profile_combined
    })

df_siswa = pd.DataFrame(data_dummy)
df_siswa.to_csv(OUTPUT_PATH, index=False, encoding="utf-8")

print(f"Berhasil membuat {len(df_siswa)} data dummy siswa!")
print(f"Distribusi Target: {df_siswa['target_ground_truth'].value_counts().to_dict()}")
print(f"File tersimpan di: {OUTPUT_PATH}")