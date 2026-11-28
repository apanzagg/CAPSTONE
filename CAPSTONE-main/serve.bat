@echo off
setlocal
cd /d "%~dp0"
set "PHP_BIN="
for /f "delims=" %%P in ('where.exe php.exe 2^>nul') do if not defined PHP_BIN call :pilih_php "%%P"
for /d %%D in ("C:\laragon\bin\php\php-*") do if not defined PHP_BIN call :pilih_php "%%~fD\php.exe"
if not defined PHP_BIN (
    echo PHP 8.3 atau lebih baru diperlukan. Pilih versi PHP di Laragon lalu jalankan serve.bat dari Terminal Laragon.
    goto gagal
)
if not exist "vendor\autoload.php" (
    echo Dependensi Laravel belum tersedia. Buka Terminal Laragon di folder ini dan jalankan composer install.
    goto gagal
)
"%PHP_BIN%" -r "require 'vendor/autoload.php';" >nul
if errorlevel 1 (
    echo Gagal memuat dependensi Laravel. Untuk berkas vendor yang hilang setelah disalin, lihat bagian Perbaikan vendor di README.md.
    goto gagal
)
echo Menjalankan Laravel Development Server...
"%PHP_BIN%" artisan serve %*
if errorlevel 1 goto gagal
pause
exit /b 0

:pilih_php
if not exist "%~1" exit /b
"%~1" -r "exit(version_compare(PHP_VERSION, '8.3', '>=') ? 0 : 1);" >nul 2>nul
if not errorlevel 1 set "PHP_BIN=%~1"
exit /b

:gagal
pause
exit /b 1
