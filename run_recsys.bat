@echo off
title RecSys AI Service - Bertsi
echo ===================================================
echo   Menjalankan Layanan Model Rekomendasi AI Bertsi
echo   FastAPI Engine (Port 8001)
echo ===================================================
cd /d "%~dp0recsys"
python main.py
pause
