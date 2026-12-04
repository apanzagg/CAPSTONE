# Capstone: Klasifikasi Varietas Pisang Berbasis Web

**Implementasi Pengolahan Citra Digital untuk Klasifikasi Jenis Pisang secara Real-Time Berbasis Web**  
Program Studi Informatika, Fakultas Teknik, Universitas Bengkulu, 2026.

Aplikasi web ini memperkirakan varietas pisang dari sebuah foto, baik yang diunggah dari galeri maupun diambil langsung melalui kamera. Model **ResNet-50** mengenali **5 varietas dari dataset BananaID**: **Ambon** (Ambon Lumut), **Cavendish**, **Kepok** (di BananaID tercatat sebagai *Saba*), **Mas**, dan **Raja**.

## Fitur utama

- **Dua mode input:** Unggah foto (`JPG`, `PNG`, `WEBP` maksimal 5 MB) atau ambil foto lewat **Kamera Langsung** dengan kontrol zoom dan panduan pengambilan gambar.
- **Praperlakuan & filter objek:** Resizing *letterbox* `224×224` yang menjaga rasio aspek serta keutuhan buah, dilengkapi peringatan jika objek terlalu dekat/terpotong di tepi gambar (*edge clipping*) dan filter penolakan citra bukan buah pisang.
- **Hasil & visualisasi tahapan:** Menampilkan 3 kandidat varietas teratas beserta skor keyakinan, analisis warna **CIE L\*a\*b\***, profil kultivar, serta visualisasi **4 tahapan pengolahan citra** (*preprocessing*, transformasi CIE L\*a\*b\*, segmentasi warna, dan ekstraksi kontur).
- **Server AI persisten dengan fallback otomatis:** Aplikasi memprioritaskan server inferensi lokal (`ai_services/server.py`) agar bobot model tetap tersimpan di memori, dan otomatis beralih ke CLI `ai_services/predict.py` bila server persisten belum aktif.
- **Riwayat pengujian:** Halaman `/history` menyediakan pencarian dan filter berdasarkan varietas, status validasi objek (`valid` / `Bukan Buah Pisang`), serta rentang tanggal.

## Tim Pengembang (Kelompok 12)

- **Achmad Apanza** (`G1A024015`)
- **Atikah Putri Utami** (`G1A024027`)
- **Agief Vemas Afrivanzah** (`G1A024037`)

## Struktur repositori

| Lokasi | Isi |
|---|---|
| `app/`, `resources/`, `routes/`, `config/`, `public/` | Aplikasi web Laravel 13 (Blade, `public/css/field.css`, dan Tailwind CSS terkompilasi di `public/css/compiled/app.css`; setelah mengubah kelas Tailwind, jalankan `npm ci` lalu `npm run build`) |
| `ai_services/` | Modul AI Python: `predict.py`, `server.py` (server HTTP persisten `/health` & `/predict`), bobot `model_varietas.pth` (ResNet-50, 5 kelas, ~94 MB), `classes_varietas.json`, dan `requirements.txt` |
| `database/` | Migrasi SQLite (`banana_classifications`). Berkas `database.sqlite` dibuat saat instalasi dan tidak ikut di-commit |
| `tests/` | Pengujian fitur halaman uji, katalog 5 varietas, alur unggah/peringatan tepi, dan riwayat (`php artisan test`) |
| `laporan/` | Aset gambar diagram, persamaan, dan tangkapan layar UI untuk dokumentasi laporan (`laporan/gambar/`) |
| `training/` | Notebook pelatihan (`train_bananaid.ipynb`), skrip otomatis di Kaggle GPU T4 (`kaggle_train.py`), skrip verifikasi split (`periksa_split_uji.py`), dan panduan pelatihan |
| `serve.bat` | Skrip pintasan Windows/Laragon untuk menjalankan `php artisan serve` (PHP 8.3+) |
| `DEPLOY-AZURE.md` | Panduan lengkap deployment aplikasi Laravel + PyTorch CPU ke VM Ubuntu di Azure for Students |
| `dataset/bananaid/` | Dataset BananaID asli (`Banana_Variety_Dataset.zip`), dipakai oleh skrip training (tidak ikut di-commit) |
| `_arsip/` | Bukti audit, pembanding model lama, dan foto uji yang dirujuk laporan (tidak ikut di-commit) |
| `.venv/` | Lingkungan Python lokal untuk inferensi dan pelatihan (tidak ikut di-commit) |

## Akurasi model

Pengukuran dilakukan pada **98 buah BananaID (392 foto) yang tidak pernah dipakai latihan**. Pembagiannya per buah,
sama dengan pengukuran model-model sebelumnya (keempat sisi satu buah selalu berada di bagian yang sama).

| | Model 12 kelas sebelumnya | Model sekarang (BananaID saja) |
|---|---|---|
| Akurasi model | 92,9% | **97,4%** (F1 makro 0,968) |
| Lolos filter dan tertebak benar di aplikasi | – | **97,4%** |

Akurasi per kematangan: mentah 100%, setengah matang 96,2%, matang 97,2%, dan terlalu matang 97,4%. Detail lengkap ada
di `training/hasil/<tanggal-jam>/hasil_training_pisang/laporan_training.json`.

**Keterbatasan (penting dibaca):**

- Semua foto BananaID adalah foto studio: satu buah pisang di atas latar abu-abu. Pada 6 foto pisang dari internet
  dengan varietas yang sama (banyak berupa satu sisir), hanya **2 yang tertebak benar**, dan model cenderung menjawab
  Kepok saat ragu. Dalam uji ketahanan, akurasi untuk pisang kecil di latar kayu atau putih turun ke 73–75%.
- Model hanya mengenal 5 varietas. Pisang dari varietas lain tetap akan ditebak sebagai salah satu dari kelima
  varietas tersebut.
- Perbaikan yang paling berpengaruh adalah menambah foto HP sungguhan untuk setiap varietas ke data latih.

## Menjalankan aplikasi di laptop (Windows + Laragon)

Kebutuhan: PHP 8.3+, Composer, dan Python 3.10+.

Jika folder ini sudah pernah disiapkan, jalankan `serve.bat` lalu buka <http://127.0.0.1:8000>.

Menyiapkan dari awal (komputer baru):

```bat
composer install
if not exist .env copy .env.example .env
findstr /x /c:"APP_KEY=" .env >nul && php artisan key:generate
python -m venv .venv
.venv\Scripts\python -m pip install -r ai_services/requirements.txt
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate
php artisan storage:link
```

Isi `PYTHON_PATH` di `.env` dengan path Python dari langkah venv, misalnya
`PYTHON_PATH="C:/proyek/CAPSTONE/.venv/Scripts/python.exe"`. Setelah menyimpan pengaturan, jalankan `serve.bat` (atau `php artisan serve`).

### Menjalankan server AI persisten (opsional, inferensi lebih cepat)

Secara default, aplikasi akan mencoba menghubungi `PYTHON_SERVER_URL` (`http://127.0.0.1:5050/predict`) terlebih dahulu sebelum jatuh ke mode CLI `predict.py`. Untuk mengaktifkan mode persisten agar model tidak dimuat ulang di setiap permintaan, jalankan di terminal terpisah:

```bat
.venv\Scripts\python.exe ai_services/server.py
```

Variabel lingkungan opsional untuk `server.py`: `AI_HOST` (default `127.0.0.1`) dan `AI_PORT` (default `5050`).

### Perbaikan vendor setelah menyalin proyek

Jika Artisan berhenti pada `EnsurePrinterIsRegisteredSubscriber.php` dengan pesan `No such file or directory`, Composer gagal menemukan berkas paket `nunomaduro/collision`. Dari Terminal Laragon (CMD) pada direktori utama proyek, jalankan:

```bat
composer reinstall nunomaduro/collision --prefer-dist
php artisan --version
```

Jika muncul pesan tentang berkas lain yang hilang, tutup server dan ubah nama folder `vendor` menjadi nama cadangan (misalnya `vendor-lama`), lalu jalankan `composer install --prefer-dist` sesuai `composer.lock`.

## Melatih ulang model

Lihat [`training/README.md`](training/README.md). Ringkasnya:

```bash
.venv/Scripts/python.exe training/kaggle_train.py --pasang
```

## Hosting

Aplikasi ini menjalankan **PHP dan Python (PyTorch)** di server yang sama. Karena itu, aplikasi ini perlu **VPS** atau
server yang mengizinkan Python. Shared hosting biasa (cPanel tanpa akses SSH/Python) tidak cukup. Panduan deploy ke Azure for Students tersedia di [`DEPLOY-AZURE.md`](DEPLOY-AZURE.md).

**Kebutuhan server:** PHP 8.3+ (ekstensi `pdo_sqlite`, `gd`, `fileinfo`), Composer, Python 3.10+, RAM minimal 2 GB
(model memakai sekitar 0,5 GB saat dimuat), dan ruang disk sekitar 1,5 GB untuk PyTorch CPU.

Langkah ringkas di server Linux (contoh: `/var/www/banana`):

```bash
# 1. Clone repositori ke server, lalu:
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate

# 2. Modul AI
python3 -m venv .venv
.venv/bin/pip install -r ai_services/requirements.txt

# 3. Isi .env: APP_ENV=production, APP_DEBUG=false, APP_URL=https://domain-anda,
#    PYTHON_PATH=/var/www/banana/.venv/bin/python

# 4. Basis data & penyimpanan foto
touch database/database.sqlite
php artisan migrate --force
php artisan storage:link

# 5. Optimasi produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Izin tulis untuk web server
sudo chown -R www-data:www-data storage bootstrap/cache database
```

Lalu:

- Arahkan *document root* web server (Nginx/Apache) ke folder `public/`.
- Di `php.ini`, atur `upload_max_filesize = 6M`, `post_max_size = 8M`, dan `max_execution_time = 180`. Untuk Nginx,
  tambahkan juga `client_max_body_size 8m;` dan `fastcgi_read_timeout 180;`.
- Dalam mode fallback CLI (`predict.py`), satu klasifikasi butuh sekitar 10–20 detik di CPU karena setiap permintaan memuat ulang model. Untuk respons yang lebih cepat, jalankan `ai_services/server.py` sebagai layanan persisten di latar belakang (misalnya lewat `systemd`), dan sesuaikan `PYTHON_SERVER_URL` di `.env` bila memakai host/port berbeda.
- File model berukuran sekitar 94 MB, di bawah batas GitHub 100 MB per file. Gunakan Git LFS jika repositori terasa
  berat.

## Sumber data

Mutrofin, S., Fatichah, C., Yuniarti, A., & Setiawan, E. (2025). *BananaID: An image dataset of banana varieties and
ripeness stages in Indonesia designed for classification* (Version 1) [Dataset]. Mendeley Data.
https://doi.org/10.17632/h6n5srjjyw.1 (lisensi CC BY 4.0).
