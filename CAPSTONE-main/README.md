# Klasifikasi Varietas Pisang

Aplikasi web untuk memperkirakan varietas pisang dari foto. Pengguna bisa mengunggah foto atau memakai kamera, lalu
melihat tiga kandidat varietas beserta keyakinan model, analisis warna CIE L\*a\*b\*, empat tahapan pengolahan citra,
dan riwayat klasifikasi.

Model mengenali **5 varietas dari dataset BananaID**: Ambon (Ambon Lumut), Cavendish, Kepok (di BananaID disebut Saba),
Mas, dan Raja. Aplikasi juga memakai filter warna dan bentuk untuk menolak gambar yang tampak bukan pisang.

## Akurasi model

Pengukuran dilakukan pada **98 buah BananaID (392 foto) yang tidak pernah dipakai latihan**. Pembagiannya per buah,
sama dengan pengukuran model-model sebelumnya.

| | Model 12 kelas sebelumnya | Model sekarang (BananaID saja) |
|---|---|---|
| Akurasi model | 92,9% | **97,4%** (F1 makro 0,968) |
| Lolos filter dan tertebak benar di aplikasi | – | **97,4%** |

Akurasi per kematangan: mentah 100%, setengah matang 96,2%, matang 97,2%, dan terlalu matang 97,4%. Detail lengkap ada
di `../training/hasil/<tanggal-jam>/hasil_training_pisang/laporan_training.json`.

**Keterbatasan (penting dibaca):**

- Semua foto BananaID adalah foto studio: satu buah pisang di atas latar abu-abu. Pada 6 foto pisang dari internet
  dengan varietas yang sama (banyak berupa satu sisir), hanya **2 yang tertebak benar**, dan model cenderung menjawab
  Kepok saat ragu. Dalam uji ketahanan, akurasi untuk pisang kecil di latar kayu atau putih turun ke 73–75%.
- Model hanya mengenal 5 varietas. Pisang dari varietas lain tetap akan ditebak sebagai salah satu dari kelima
  varietas tersebut.
- Perbaikan yang paling berpengaruh adalah menambah foto HP sungguhan untuk setiap varietas ke data latih.

## Menjalankan di laptop (Windows + Laragon)

Jika folder ini sudah pernah disiapkan:

1. Jalankan `serve.bat`.
2. Buka <http://127.0.0.1:8000>.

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
`PYTHON_PATH="C:/proyek/CAPSTONE-main/.venv/Scripts/python.exe"`. Setelah menyimpan pengaturan, jalankan `serve.bat`.

### Perbaikan vendor setelah menyalin proyek

Jika Artisan berhenti pada `EnsurePrinterIsRegisteredSubscriber.php` dengan pesan `No such file or directory`, Composer gagal menemukan berkas paket `nunomaduro/collision`. Dari Terminal Laragon (CMD) pada komputer penerima, masuk ke direktori yang berisi `artisan` dan `composer.lock`, lalu jalankan:

```bat
composer reinstall nunomaduro/collision --prefer-dist
php artisan --version
```

Jika muncul pesan tentang berkas lain yang hilang, tutup server dan ubah nama folder `vendor` menjadi nama cadangan yang belum dipakai (misalnya `vendor-lama`). Jalankan `composer install --prefer-dist` untuk memasang seluruh paket sesuai `composer.lock`. Setelah Artisan menampilkan versi Laravel, jalankan `serve.bat`. Pemasangan memerlukan akses internet jika paket belum ada di cache Composer.

## Komponen

| Lokasi | Isi |
|---|---|
| `app/`, `resources/`, `routes/` | Aplikasi web Laravel 13 (Blade dan CSS lokal. Setelah mengubah kelas Tailwind, jalankan `npm ci` lalu `npm run build`) |
| `ai_services/predict.py` | Prapemrosesan, filter bukan-pisang, inferensi ResNet-50, dan profil varietas |
| `ai_services/model_varietas.pth` | Bobot model (ResNet-50, 5 kelas, sekitar 94 MB) |
| `ai_services/classes_varietas.json` | Urutan kelas model |
| `ai_services/requirements.txt` | Dependensi Python (PyTorch CPU, OpenCV, Pillow, NumPy) |
| `database/` | Migrasi. Basis data SQLite dibuat saat instalasi dan tidak ikut di-commit |
| `tests/` | Tes halaman, katalog, alur unggah, dan riwayat (`php artisan test`) |

Model dilatih ulang di Kaggle dengan `../training/kaggle_train.py`. Lihat [`../training/README.md`](../training/README.md).

## Hosting

Aplikasi ini menjalankan **PHP dan Python (PyTorch)** di server yang sama. Karena itu, aplikasi ini perlu **VPS** atau
server yang mengizinkan Python. Shared hosting biasa (cPanel tanpa akses SSH/Python) tidak cukup.

**Kebutuhan server:** PHP 8.3+ (ekstensi `pdo_sqlite`, `gd`, `fileinfo`), Composer, Python 3.10+, RAM minimal 2 GB
(model memakai sekitar 0,5 GB saat dimuat), dan ruang disk sekitar 1,5 GB untuk PyTorch CPU.

Langkah di server Linux (contoh: `/var/www/banana`):

```bash
# 1. Salin isi folder CAPSTONE-main ke server (git clone atau unggah), lalu:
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
- Satu klasifikasi butuh sekitar 10–20 detik di CPU, karena setiap permintaan memuat ulang model. Jika ingin lebih
  cepat, jalankan modul AI sebagai layanan terpisah yang memuat model sekali saja (misalnya FastAPI).
- File model berukuran sekitar 94 MB, di bawah batas GitHub 100 MB per file. Gunakan Git LFS jika repositori terasa
  berat.

## Sumber data

Mutrofin, S., Fatichah, C., Yuniarti, A., & Setiawan, E. (2025). *BananaID: An image dataset of banana varieties and
ripeness stages in Indonesia designed for classification* (Version 1) [Dataset]. Mendeley Data.
https://doi.org/10.17632/h6n5srjjyw.1 (CC BY 4.0).
