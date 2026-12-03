# Daftar Modul Bedah Fitur End-to-End (`fitur/`)

Setiap modul di folder ini membedah satu kelompok fitur **dari interaksi pengguna di browser -> Frontend Blade/JS -> Route -> Middleware -> Controller -> Service -> FastAPI/Python (jika ada) -> Model & MySQL -> Tampilan akhir**.

| No | Modul Fitur | Aktor | File Utama yang Dibedah |
| :--- | :--- | :--- | :--- |
| 1 | [Autentikasi & Manajemen Role](./autentikasi-dan-role.md) | Pengunjung, Siswa, Admin | `AuthController`, `ForgotPasswordController`, `AdminMiddleware`, `auth/*.blade.php` |
| 2 | [Kuesioner Profil Siswa 6 Langkah](./kuesioner-profil-siswa.md) | Siswa | `QuestionnaireController`, `CheckQuestionnaire`, `questionnaire/index.blade.php` |
| 3 | [Rekomendasi Hybrid & Detail Beasiswa](./rekomendasi-dan-detail-beasiswa.md) | Siswa, Admin | `RecommendationController`, `ScholarshipController`, `RecommendationService`, `recsys/main.py` |
| 4 | [Manajemen Beasiswa & Retraining AI](./manajemen-beasiswa-dan-retrain.md) | Admin | `AdminDashboardController`, `AdminScholarshipController`, `RetrainService`, `pipeline_manager.py` |
| 5 | [Crawling Beasiswa & Manajemen Akun](./crawling-beasiswa-dan-manajemen-akun.md) | Admin | `AdminCrawlerController`, `CrawlingPipelineService`, `domainBeasiswa.py`, `AdminUserController` |

> Kembali ke [Peta Pembelajaran](../00-peta-pembelajaran.md) atau [README](../README.md).
