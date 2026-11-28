"""Jalankan training model varietas pisang di Kaggle (GPU T4 gratis) secara otomatis.

Langkah:
  1. Unggah BananaID sebagai dataset privat di akun Kaggle Anda (hanya sekali, dilewati jika sudah ada).
  2. Kirim notebook train_bananaid.ipynb ke Kaggle dan jalankan dengan GPU T4.
  3. Tunggu sampai selesai, lalu unduh hasilnya ke training/hasil/<tanggal-jam>/.
  4. (Opsional, --pasang) Salin model baru ke CAPSTONE-main/ai_services/ (model lama dicadangkan).

Syarat: paket `kaggle` terpasang dan token API ada di ~/.kaggle (access_token atau kaggle.json).
Akun Kaggle harus sudah verifikasi nomor HP agar GPU dan Internet bisa dipakai.

Contoh (dari folder utama proyek):
  .venv/Scripts/python.exe training/kaggle_train.py
  .venv/Scripts/python.exe training/kaggle_train.py --pasang
  .venv/Scripts/python.exe training/kaggle_train.py --unduh-saja --pasang   # ambil hasil run terakhir
"""
import argparse
import json
import os
import shutil
import subprocess
import sys
import tempfile
import time

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TRAINING_DIR = os.path.join(ROOT, "training")
NOTEBOOK = os.path.join(TRAINING_DIR, "train_bananaid.ipynb")
DATASET_ZIP = os.path.join(ROOT, "dataset", "bananaid", "Banana_Variety_Dataset.zip")
AI_SERVICES = os.path.join(ROOT, "CAPSTONE-main", "ai_services")

DATASET_SLUG = "bananaid-varietas-pisang"
DATASET_TITLE = "BananaID Varietas Pisang"
KERNEL_SLUG = "training-varietas-pisang-bananaid"
KERNEL_TITLE = "Training Varietas Pisang BananaID"
ACCELERATOR = "NvidiaTeslaT4"

DESKRIPSI_DATASET = (
    "Salinan privat BananaID untuk training aplikasi klasifikasi varietas pisang.\n\n"
    "Sumber: Mutrofin, S., Fatichah, C., Yuniarti, A., & Setiawan, E. (2025). BananaID: An image dataset of "
    "banana varieties and ripeness stages in Indonesia designed for classification (Version 1). Mendeley Data. "
    "https://doi.org/10.17632/h6n5srjjyw.1 (CC BY 4.0)."
)


def kaggle(*args, check=True):
    env = dict(os.environ, PYTHONIOENCODING="utf-8")
    r = subprocess.run([sys.executable, "-m", "kaggle", *args], capture_output=True, text=True,
                       encoding="utf-8", errors="replace", env=env)
    out = (r.stdout + r.stderr).strip()
    if check and r.returncode != 0:
        raise SystemExit(f"Perintah gagal: kaggle {' '.join(args)}\n{out}")
    return r.returncode, out


def log(msg):
    print(time.strftime("[%H:%M:%S]"), msg, flush=True)


def username():
    _, out = kaggle("config", "view")
    for line in out.splitlines():
        if "username:" in line:
            nama = line.split("username:", 1)[1].strip()
            if nama and nama != "None":
                return nama
    raise SystemExit("Username Kaggle tidak ditemukan. Pastikan token API ada di ~/.kaggle.")


def siapkan_dataset(user, perbarui):
    ref = f"{user}/{DATASET_SLUG}"
    kode, out = kaggle("datasets", "status", ref, check=False)
    ada = kode == 0 and "ready" in out.lower()
    if ada and not perbarui:
        log(f"Dataset {ref} sudah ada, tidak diunggah ulang.")
        return ref
    if not os.path.isfile(DATASET_ZIP):
        raise SystemExit(f"File dataset tidak ditemukan: {DATASET_ZIP}")
    with tempfile.TemporaryDirectory() as tmp:
        shutil.copy2(DATASET_ZIP, tmp)
        with open(os.path.join(tmp, "dataset-metadata.json"), "w", encoding="utf-8") as f:
            json.dump({"title": DATASET_TITLE, "id": ref, "licenses": [{"name": "CC-BY-4.0"}],
                       "description": DESKRIPSI_DATASET}, f, indent=2)
        if ada:
            log(f"Mengunggah versi baru dataset {ref} ...")
            kaggle("datasets", "version", "-p", tmp, "-m", "Perbarui BananaID")
        else:
            log(f"Mengunggah dataset privat {ref} ({os.path.getsize(DATASET_ZIP) / 1e6:.0f} MB) ...")
            kaggle("datasets", "create", "-p", tmp)
    for _ in range(60):  # Kaggle perlu waktu memproses dataset baru
        kode, out = kaggle("datasets", "status", ref, check=False)
        if kode == 0 and "ready" in out.lower():
            log("Dataset siap dipakai.")
            return ref
        time.sleep(10)
    raise SystemExit(f"Dataset {ref} belum siap setelah 10 menit. Coba jalankan ulang skrip ini nanti.")


def jalankan_notebook(user, dataset_ref):
    ref = f"{user}/{KERNEL_SLUG}"
    with tempfile.TemporaryDirectory() as tmp:
        shutil.copy2(NOTEBOOK, tmp)
        with open(os.path.join(tmp, "kernel-metadata.json"), "w", encoding="utf-8") as f:
            json.dump({
                "id": ref,
                "title": KERNEL_TITLE,
                "code_file": os.path.basename(NOTEBOOK),
                "language": "python",
                "kernel_type": "notebook",
                "is_private": True,
                "enable_gpu": True,
                "enable_internet": True,  # untuk mengunduh bobot awal ResNet-50 ImageNet
                "dataset_sources": [dataset_ref],
                "competition_sources": [],
                "kernel_sources": [],
                "model_sources": [],
            }, f, indent=2)
        log(f"Mengirim notebook ke Kaggle sebagai {ref} (GPU T4) ...")
        _, out = kaggle("kernels", "push", "-p", tmp, "--accelerator", ACCELERATOR)
        print(out)
    log(f"Pantau di browser: https://www.kaggle.com/code/{ref}")
    return ref


def tunggu(ref, batas_menit=180):
    mulai, terakhir, pernah_aktif = time.time(), None, False
    while time.time() - mulai < batas_menit * 60:
        kode, out = kaggle("kernels", "status", ref, check=False)
        status = out.lower()
        if status != terakhir:
            log(out)
            terakhir = status
        if any(s in status for s in ("queued", "running")):
            pernah_aktif = True
        # status "complete" sebelum notebook terlihat berjalan bisa jadi milik versi sebelumnya
        if "complete" in status and (pernah_aktif or time.time() - mulai > 300):
            return True
        if any(s in status for s in ("error", "cancel")) and (pernah_aktif or time.time() - mulai > 300):
            return False
        time.sleep(60)
    raise SystemExit(f"Training belum selesai setelah {batas_menit} menit. Jalankan dengan --unduh-saja nanti.")


def unduh(ref):
    tujuan = os.path.join(TRAINING_DIR, "hasil", time.strftime("%Y%m%d-%H%M"))
    os.makedirs(tujuan, exist_ok=True)
    log(f"Mengunduh output notebook ke {tujuan} ...")
    kaggle("kernels", "output", ref, "-p", tujuan)
    return tujuan


def ringkas(folder):
    path = os.path.join(folder, "hasil_training_pisang", "laporan_training.json")
    if not os.path.isfile(path):
        log("laporan_training.json tidak ada. Periksa file log di folder hasil.")
        return None
    lap = json.load(open(path, encoding="utf-8"))
    print("\n===== RINGKASAN TRAINING =====")
    print("Kelas            :", ", ".join(lap["kelas"]))
    print("Device           :", lap.get("device"))
    print("Epoch            :", lap["epoch_dijalankan"], "dijalankan, terbaik epoch", lap["epoch_terbaik"])
    print(f"Lama training    : {lap.get('lama_training_menit')} menit")
    print(f"Akurasi uji      : {lap['akurasi_uji'] * 100:.1f}%  (F1 makro {lap['f1_uji']:.3f}, buah sisihan)")
    print("Per kematangan   :", lap.get("akurasi_uji_per_kematangan"))
    print("Ketahanan        :", {k["kondisi"]: k["akurasi %"] for k in lap.get("ketahanan", [])})
    return lap


def pasang(folder):
    sumber = os.path.join(folder, "hasil_training_pisang")
    cadangan = os.path.join(TRAINING_DIR, "hasil", "cadangan_" + time.strftime("%Y%m%d-%H%M%S"))
    os.makedirs(cadangan, exist_ok=True)
    for fn in ("model_varietas.pth", "classes_varietas.json"):
        lama = os.path.join(AI_SERVICES, fn)
        if os.path.isfile(lama):
            shutil.copy2(lama, cadangan)
        shutil.copy2(os.path.join(sumber, fn), AI_SERVICES)
    log(f"Model baru terpasang di {AI_SERVICES} (model sebelumnya dicadangkan di {cadangan}).")


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--pasang", action="store_true", help="salin model baru ke CAPSTONE-main/ai_services")
    ap.add_argument("--unduh-saja", action="store_true", help="jangan training, hanya unduh hasil run terakhir")
    ap.add_argument("--perbarui-dataset", action="store_true", help="unggah ulang BananaID sebagai versi baru")
    args = ap.parse_args()

    user = username()
    log(f"Akun Kaggle: {user}")
    ref = f"{user}/{KERNEL_SLUG}"
    if not args.unduh_saja:
        dataset_ref = siapkan_dataset(user, args.perbarui_dataset)
        jalankan_notebook(user, dataset_ref)
        time.sleep(30)
        if not tunggu(ref):
            folder = unduh(ref)
            raise SystemExit(f"Training gagal di Kaggle. Log tersimpan di {folder}.")
    folder = unduh(ref)
    lap = ringkas(folder)
    if args.pasang:
        if lap is None:
            raise SystemExit("Hasil training tidak lengkap, model tidak dipasang.")
        pasang(folder)


if __name__ == "__main__":
    main()
