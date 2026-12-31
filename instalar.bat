@echo off
setlocal
cd /d "%~dp0"
echo ==============================================
echo  AULA DIGITAL UNOi - Instalador (Windows)
echo  COBACH Guerrero Plantel 16 Acapulco
echo ==============================================
echo.
powershell -ExecutionPolicy Bypass -File "%~dp0INSTALAR.ps1"
echo.
pause
