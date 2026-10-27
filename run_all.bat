@echo off
title Bertsi Recommendation System - All Services
echo ===================================================
echo   Menjalankan Seluruh Layanan Aplikasi Bertsi
echo ===================================================
echo 1. Membuka Layanan Python RecSys (Port 8001)...
start "RecSys AI Engine (8001)" cmd /k "cd /d %~dp0recsys && python main.py"

echo 2. Membuka Layanan Web Laravel (Port 8000)...
start "Laravel Web App (8000)" cmd /k "cd /d %~dp0web && php -d upload_max_filesize=1024M -d post_max_size=1024M -d memory_limit=1024M -d max_execution_time=600 artisan serve"

echo.
echo Kedua layanan telah dijalankan di jendela terminal masing-masing.
echo Anda dapat mengakses aplikasi di: http://127.0.0.1:8000
timeout /t 5
