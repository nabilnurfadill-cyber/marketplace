@echo off
cd /d "%~dp0"
where php >nul 2>nul || set "PATH=C:\xampp\php;%PATH%"
where php >nul 2>nul || (echo PHP tidak ditemukan. Instal XAMPP dulu. & pause & exit /b 1)
set "X=-d extension=intl -d extension=mbstring -d extension=openssl"
php -r "exit(extension_loaded('intl')&&extension_loaded('mbstring')&&extension_loaded('openssl')?0:1);" && set "X="
start "" cmd /c "timeout /t 2 >nul & start http://localhost:8080"
echo Jalan di http://localhost:8080  (Ctrl+C untuk berhenti)
php %X% -S localhost:8080 -t public vendor\codeigniter4\framework\system\rewrite.php
pause
