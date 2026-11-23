@echo off
title LOKAPANTAU - Local Server (XAMPP MySQL)
cd /d "%~dp0"
echo =========================================================
echo   LOKAPANTAU - TECHCOMFEST 2027 (Sub-Tema 1)
echo   Pastikan Apache/MySQL XAMPP sudah aktif di port 3306.
echo   Membuka server lokal di: http://127.0.0.1:8000
echo =========================================================
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
pause
