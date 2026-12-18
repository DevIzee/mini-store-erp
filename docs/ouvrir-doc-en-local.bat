@echo off
title Documentation - serveur local
cd /d "%~dp0"
echo Demarrage du serveur local de la documentation...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0_outils\serve.ps1"
echo.
echo Le serveur est arrete.
pause
