@echo off
chcp 65001 >nul
title Pulihkan SPORTA
echo PEMULIHAN SPORTA DARI CADANGAN
echo.
echo Seret berkas SPORTA-....zip ke jendela ini, lalu tekan Enter.
echo.
for /f "delims=" %%p in ('dir /b /s /o-n "C:\laragon\bin\php\php.exe" 2^>nul') do if not defined PHP set "PHP=%%p"
if not defined PHP (echo PHP Laragon tidak ditemukan. & pause & exit /b 1)
"%PHP%" "%~dp0artisan" sporta:pulihkan %*
echo.
pause
