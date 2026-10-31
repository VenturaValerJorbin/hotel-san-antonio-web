@echo off
cd /d "%~dp0"
set "HOTEL_PHP=C:\xampp\php\php.exe"
if not exist "%HOTEL_PHP%" set "HOTEL_PHP=php"
echo Hotel San Antonio - Laravel
echo Activa MySQL en XAMPP. Abre http://127.0.0.1:8000
"%HOTEL_PHP%" artisan serve --host=127.0.0.1 --port=8000
pause
