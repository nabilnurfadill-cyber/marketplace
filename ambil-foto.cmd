@echo off
cd /d "%~dp0"
where php >nul 2>nul || set "PATH=C:\xampp\php;%PATH%"
set /p KEY=Tempel API key Pexels: 
php -d extension=openssl ambil-foto.php %KEY%
pause
