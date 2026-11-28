# Deploy capstone ke Azure for Students

Panduan ini menjalankan Laravel, model PyTorch CPU, SQLite, dan foto unggahan di satu VM Ubuntu. Hasilnya adalah alamat HTTPS yang dapat dibuka dari HP saat laptop pengembang mati. Asumsinya akun tim memenuhi syarat Azure for Students dan VM dipakai untuk demo. Lakukan langkah instalasi awal pada VM baru.

## 1. Aktifkan kredit dan buat VM

1. Daftar di [Azure for Students](https://azure.microsoft.com/free/students/) dan selesaikan verifikasi mahasiswa. Microsoft memberi kredit US$100 selama 12 bulan untuk mahasiswa yang memenuhi syarat, tanpa kartu kredit. Pastikan nama langganannya **Azure for Students** dan biarkan *spending limit* aktif.
2. Di [Azure Portal](https://portal.azure.com), buka **Virtual machines → Create → Azure virtual machine**. Buat resource group khusus, misalnya `rg-capstone-pisang`. Pilih **Ubuntu Server 24.04 LTS**, arsitektur **x64**, pengguna `azureuser`, dan autentikasi **SSH public key**. Unduh kunci privat `.pem` ke laptop.
3. Untuk demo awal pilih sekitar **2 vCPU dan 4 GiB RAM**, misalnya B2s jika tersedia. Ini perkiraan kapasitas awal. Periksa estimasi biaya VM, disk dan IP di region pilihan sebelum memilih **Create**. Kredit US$100 berlaku untuk total penggunaan, sehingga durasi pemakaian bergantung pada harga dan lama VM menyala.
4. Pasang **public IPv4**. Izinkan TCP **80** dan **443** untuk pengunjung. Izinkan TCP **22** untuk SSH dari IP publik laptop kamu. Pengaturannya ada di aturan masuk jaringan VM (*Network security group*).
5. Buka resource **Public IP address → Configuration → DNS name label** dan pilih nama yang tersedia. Simpan, lalu salin **DNS name/FQDN lengkap** yang ditampilkan Azure. Gunakan nama tersebut pada semua langkah selanjutnya. Dengan nama bawaan Azure, kamu bisa menyiapkan HTTPS tanpa membeli domain.

Rujukan: [syarat Azure for Students](https://learn.microsoft.com/en-us/azure/education-hub/about-azure-for-students), [pembuatan VM](https://learn.microsoft.com/en-us/azure/virtual-machines/linux/quick-create-portal), [pengaturan nama DNS](https://learn.microsoft.com/en-us/azure/virtual-machines/create-fqdn), dan [batas pengeluaran](https://learn.microsoft.com/en-us/azure/cost-management-billing/manage/spending-limit).

## 2. Kirim aplikasi dari Windows

GitHub bisa tetap digunakan untuk menyimpan kode. Untuk deployment pertama, paketkan salinan lokal yang sudah diuji. Paket ini memuat kode, model, migrasi, dan aset tampilan. Basis data produksi akan dibuat di server. Berkas lingkungan, laporan, dataset pelatihan, dan unggahan lokal tetap di laptop.

Buka PowerShell. Ganti nilai `$server` dengan DNS dari Azure dan `$key` dengan lokasi kunci yang kamu unduh.

```powershell
Set-Location 'C:\Users\Panzuy\Desktop\CP 12 YANG INI FIKS\CAPSTONE-main'
$server = 'GANTI-DENGAN-DNS-LENGKAP-DARI-AZURE'
$key = "$env:USERPROFILE\Downloads\capstone-pisang_key.pem"
$paket = Join-Path $env:TEMP 'capstone-pisang-deploy.tar.gz'

tar.exe -czf $paket artisan composer.json composer.lock .env.example app bootstrap/app.php bootstrap/providers.php config database/migrations resources routes public/.htaccess public/index.php public/robots.txt public/favicon.ico public/css public/images ai_services/predict.py ai_services/requirements.txt ai_services/classes_varietas.json ai_services/model_varietas.pth
if ($LASTEXITCODE -ne 0) { throw 'Pembuatan paket gagal.' }
scp -i $key $paket "azureuser@${server}:capstone-pisang-deploy.tar.gz"
if ($LASTEXITCODE -ne 0) { throw 'Pengiriman paket gagal.' }
ssh -i $key "azureuser@$server"
```

Setelah SSH tersambung, jalankan perintah berikut di **terminal Ubuntu**. Contoh ini memakai Apache dan PHP 8.3 dari Ubuntu 24.04.

## 3. Pasang Laravel dan model di Ubuntu

```bash
sudo apt update
sudo apt install -y apache2 libapache2-mod-php8.3 php8.3-cli php8.3-mbstring php8.3-xml php8.3-curl php8.3-sqlite3 php8.3-gd php8.3-zip composer unzip python3-venv certbot python3-certbot-apache
sudo install -d -o "$USER" -g www-data -m 0755 /var/www/banana
cd /var/www/banana
tar -xzf ~/capstone-pisang-deploy.tar.gz
mkdir -p bootstrap/cache storage/app/{public,private} storage/framework/{cache/data,sessions,views} storage/logs
cp .env.example .env
composer install --no-dev --optimize-autoloader --no-interaction
python3 -m venv .venv
.venv/bin/python -m pip install --upgrade pip
.venv/bin/python -m pip install torch torchvision --index-url https://download.pytorch.org/whl/cpu
.venv/bin/python -m pip install -r ai_services/requirements.txt
.venv/bin/python -c "import torch, torchvision, cv2; print(torch.__version__, cv2.__version__)"
```

Masukkan DNS lengkap saat diminta, misalnya nama yang berakhiran `.cloudapp.azure.com`. Pakai nama host saja tanpa `https://` atau garis miring. Jalankan blok ini dalam sesi SSH yang sama.

```bash
read -rp 'Nama DNS lengkap VM: ' DOMAIN
sed -i -e 's/^APP_ENV=.*/APP_ENV=production/' \
       -e 's/^APP_DEBUG=.*/APP_DEBUG=false/' \
       -e "s|^APP_URL=.*|APP_URL=https://$DOMAIN|" \
       -e 's|^PYTHON_PATH=.*|PYTHON_PATH=/var/www/banana/.venv/bin/python|' .env
php artisan key:generate --force
sudo chgrp www-data .env
chmod 640 .env

# SQLite menyimpan jurnal di direktori yang sama dengan file database.
# Direktori khusus ini memberi akses tulis tanpa membuka direktori kode migrasi.
sudo install -d -o www-data -g www-data -m 0750 /var/lib/banana
sudo -u www-data touch /var/lib/banana/database.sqlite
echo 'DB_DATABASE=/var/lib/banana/database.sqlite' >> .env
sudo chown -R www-data:www-data storage bootstrap/cache
sudo -u www-data php artisan migrate --force
php artisan storage:link
sudo -u www-data php artisan optimize
```

`APP_KEY` dibuat sekali pada instalasi pertama. Simpan `.env`, direktori database SQLite, dan `storage/app/public` saat memperbarui kode. CSS produksi sudah ada dalam paket ini. [Panduan deployment Laravel](https://laravel.com/docs/13.x/deployment) · [Instalasi PyTorch CPU](https://pytorch.org/get-started/locally/)

## 4. Aktifkan alamat web dan HTTPS

```bash
sudo a2enmod rewrite
sudo tee /etc/apache2/sites-available/banana.conf >/dev/null <<EOF
<VirtualHost *:80>
    ServerName $DOMAIN
    DocumentRoot /var/www/banana/public
    <Directory /var/www/banana/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <Directory /var/www/banana/storage/app/public>
        Options -Indexes
        AllowOverride None
        Require all granted
        php_admin_flag engine Off
    </Directory>
    php_admin_value upload_max_filesize 6M
    php_admin_value post_max_size 8M
    php_admin_value max_execution_time 180
</VirtualHost>
EOF
sudo a2ensite banana
sudo apache2ctl configtest
sudo systemctl reload apache2
curl -fsS -o /dev/null -w '%{http_code}\n' -H "Host: $DOMAIN" http://127.0.0.1/up
```

Jika pemeriksaan lokal menampilkan `200`, buka `http://DNS-KAMU/up` dari laptop untuk memeriksa DNS dan port 80. Selanjutnya jalankan perintah berikut di Ubuntu. Masukkan email dan setujui ketentuan penerbitan sertifikat saat diminta.

```bash
sudo certbot --apache --redirect -d "$DOMAIN"
curl -fsS -o /dev/null -w '%{http_code}\n' "https://$DOMAIN/up"
sudo certbot renew --dry-run
```

Tautan yang dibagikan adalah `https://DNS-KAMU/`. [Petunjuk Certbot untuk Apache](https://certbot.eff.org/instructions?ws=apache&os=snap)

## 5. Periksa demo dari HP

- Matikan Wi-Fi HP dan buka alamat HTTPS melalui data seluler. Pastikan beranda dan kelima foto katalog tampil.
- Unggah satu JPG pisang di bawah 5 MB. Pastikan halaman hasil memuat nama prediksi, skor, dan empat gambar tahapan.
- Buka Riwayat, pilih sampelnya, lalu muat ulang halaman. Hasil dan foto harus tetap terbuka. Semua pengunjung bisa membuka riwayat bersama, jadi gunakan foto yang boleh dilihat publik.
- Pilih Kamera Langsung, izinkan akses, ambil foto, lalu jalankan klasifikasi. Alamat HTTPS diperlukan untuk akses kamera pada browser ponsel. [Dokumentasi kamera browser](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia)
- Jika beranda berhasil tetapi prediksi gagal, uji berkas Python dan akses tulis dengan akun yang menjalankan web. Gunakan salinan sementara gambar contoh karena skrip inferensi dapat menulis berkas tahapan di folder foto.

```bash
cd /var/www/banana
uji=$(sudo -u www-data mktemp -d)
sudo -u www-data cp public/images/bananaid/cavendish.webp "$uji/sampel.webp"
sudo -u www-data .venv/bin/python ai_services/predict.py "$uji/sampel.webp"
sudo tail -n 40 storage/logs/laravel.log
```

Untuk menghemat kredit setelah sesi demo, gunakan **Stop** di portal dan pastikan status menjadi **Stopped (deallocated)**. Selama VM berhenti, alamat aplikasi tidak melayani permintaan. Disk dan IP publik dapat tetap memakai kredit. [Status dan penagihan VM](https://learn.microsoft.com/en-us/azure/virtual-machines/states-billing)
