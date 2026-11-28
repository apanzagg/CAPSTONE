# Training model varietas pisang (Kaggle)

Model dilatih di **Kaggle** dengan GPU T4 gratis, bukan di laptop. Seluruh prosesnya dijalankan oleh satu skrip dari
laptop: unggah dataset, jalankan notebook, tunggu, lalu unduh hasilnya.

| File | Isi |
|---|---|
| `train_bananaid.ipynb` | Notebook training yang dijalankan di Kaggle: ResNet-50 (bobot awal ImageNet), 5 kelas BananaID |
| `kaggle_train.py` | Skrip otomatis: unggah dataset → jalankan notebook di GPU T4 → tunggu → unduh hasil → (opsional) pasang |
| `hasil/<tanggal-jam>/` | Hasil unduhan setiap run: model, `laporan_training.json`, grafik, dan log Kaggle |

## Syarat (sekali saja)

1. Akun Kaggle yang sudah **verifikasi nomor HP**. Tanpa verifikasi, GPU dan Internet tidak bisa dipakai.
2. Token API di `~/.kaggle/` (Kaggle → Settings → API → *Generate New Token*).
3. Paket `kaggle` di Python lokal: `python -m pip install kaggle`.

## Menjalankan

Dari folder utama proyek:

```bash
.venv/Scripts/python.exe training/kaggle_train.py --pasang
```

Yang dikerjakan skrip:

1. Mengunggah `dataset/bananaid/Banana_Variety_Dataset.zip` sebagai dataset **privat** `<username>/bananaid-varietas-pisang`.
   Langkah ini dilewati jika dataset sudah ada. Untuk mengunggah ulang, pakai `--perbarui-dataset`.
2. Mengirim `train_bananaid.ipynb` sebagai notebook privat `<username>/training-varietas-pisang-bananaid`, lalu
   menjalankannya dengan GPU T4. Satu run memakan waktu sekitar 10–20 menit.
3. Mengecek status setiap menit sampai notebook selesai, lalu mengunduh output ke `training/hasil/<tanggal-jam>/`.
4. Dengan `--pasang`: menyalin `model_varietas.pth` dan `classes_varietas.json` ke `CAPSTONE-main/ai_services/`.
   Model sebelumnya dicadangkan ke `training/hasil/cadangan_<tanggal-jam>/`.

Tanpa `--pasang`, model hanya diunduh. Periksa ringkasannya dulu, lalu pasang dengan
`training/kaggle_train.py --unduh-saja --pasang`. Perintah itu mengambil hasil run terakhir tanpa training ulang.

## Isi notebook (ringkas)

- **Data**: BananaID saja, berisi 1.960 foto dari 490 buah dan 5 varietas. Saba ditampilkan sebagai Kepok.
- **Pembagian per buah** (keempat sisi satu buah selalu di bagian yang sama): 20% buah untuk uji, dengan pembagian
  yang sama seperti pengukuran model-model sebelumnya (seed 42), 15% sisanya untuk validasi, dan sisanya untuk latihan.
- **Cap tanggal kamera dihapus.** Cap oranye di pojok kiri bawah hanya ada di foto Ambon, Raja, dan Saba. Kalau
  dibiarkan, model bisa menebak varietas dari cap tersebut.
- **Augmentasi**: latar abu-abu studio diganti latar acak dan ukuran pisang diubah (meniru foto HP), lampu berwarna,
  rotasi, potong, flip, blur, dan kecerahan.
- **Output**: `model_varietas.pth` (format sama dengan yang dibaca `predict.py`), `classes_varietas.json`,
  `laporan_training.json` (akurasi, F1, confusion matrix, uji ketahanan), `grup_uji.json`, dan grafik.

Notebook dan eksperimen lama yang memakai dataset Roboflow ada di `../_arsip/`.

## Memeriksa pemisahan data uji

Dari direktori utama proyek, jalankan pemeriksaan berikut dengan Python yang memiliki Pillow.

```powershell
.venv/Scripts/python.exe training/periksa_split_uji.py dataset/bananaid/asli training/hasil/20261117-0751/hasil_training_pisang/grup_uji.json
```

Skrip menghitung jumlah foto per kelompok uji, memeriksa keempat sisi setiap buah, lalu membandingkan ukuran dan piksel RGB dengan foto di luar set uji. Foto yang berbeda sudut pengambilan atau hasil penyuntingan dapat memiliki piksel berbeda meskipun objeknya sama.
