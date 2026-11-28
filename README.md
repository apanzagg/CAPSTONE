# Capstone: Klasifikasi Varietas Pisang Berbasis Web

**Implementasi Pengolahan Citra Digital untuk Klasifikasi Jenis Pisang secara Real-Time Berbasis Web**
Program Studi Informatika, Fakultas Teknik, Universitas Bengkulu, 2026.

Aplikasi web ini memperkirakan varietas pisang dari sebuah foto, baik yang diunggah maupun diambil dengan kamera. Model
ResNet-50 mengenali **5 varietas dari dataset BananaID**: Ambon, Cavendish, Kepok (Saba), Mas, dan Raja. Hasilnya
dilengkapi tiga kandidat teratas, analisis warna CIE L\*a\*b\*, visualisasi empat tahapan pengolahan citra, filter citra
bukan pisang, dan riwayat pengujian.

## Isi folder

| Folder | Isi |
|---|---|
| `laporan/` | Laporan capstone (`.docx`) beserta seluruh gambarnya |
| `CAPSTONE-main/` | Aplikasi web (Laravel 13 + modul AI Python). Panduan instalasi dan hosting ada di [`CAPSTONE-main/README.md`](CAPSTONE-main/README.md) |
| `training/` | Notebook pelatihan, skrip yang menjalankannya otomatis di Kaggle (GPU T4), dan hasil pelatihan |
| `dataset/bananaid/` | Dataset BananaID asli (`Banana_Variety_Dataset.zip`), dipakai oleh skrip training |
| `_arsip/` | Bukti audit, pembanding model lama, dan foto uji yang dirujuk laporan |
| `.venv/` | Lingkungan Python lokal untuk inferensi dan pelatihan |

## Hasil utama

- Akurasi **97,4%** (F1 makro 0,968) pada 392 foto dari 98 buah BananaID yang tidak pernah dipakai pelatihan.
  Pembagian datanya per buah, jadi keempat sisi satu buah selalu berada di bagian yang sama.
- Detail pengujian (per varietas, ketahanan terhadap kondisi foto, filter bukan-pisang, black-box, dan waktu proses)
  ada di Bab III laporan.

## Menjalankan aplikasi (ringkas)

Pada laptop proyek, jalankan `CAPSTONE-main/serve.bat` untuk membuka server lokal.

Kebutuhan: PHP 8.3+, Composer, dan Python 3.10+.

```bash
cd CAPSTONE-main
composer install
copy .env.example .env
php artisan key:generate
python -m venv .venv
.venv\Scripts\python -m pip install -r ai_services/requirements.txt
if not exist database\database.sqlite type nul > database\database.sqlite
php artisan migrate
php artisan storage:link
php artisan serve
```

Setelah itu, isi `PYTHON_PATH` di `.env` dengan path Python dari venv tersebut, lalu buka <http://127.0.0.1:8000>.

## Melatih ulang model

Lihat [`training/README.md`](training/README.md). Ringkasnya:

```bash
python training/kaggle_train.py --pasang
```

## Sumber data

Mutrofin, S., Fatichah, C., Yuniarti, A., & Setiawan, E. (2025). *BananaID: An image dataset of banana varieties and
ripeness stages in Indonesia designed for classification* (Version 1) [Dataset]. Mendeley Data.
https://doi.org/10.17632/h6n5srjjyw.1 (lisensi CC BY 4.0).
