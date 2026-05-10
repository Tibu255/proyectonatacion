@echo off
REM Abre el panel de control de XAMPP (Apache / MySQL / etc.)
cd /d "%~dp0..\.."
if exist "xampp-control.exe" (
    start "" "%CD%\xampp-control.exe"
) else (
    echo No encuentro xampp-control.exe en: %CD%
    pause
)
