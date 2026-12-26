@echo off
cd /d "%~dp0"
set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"
if not "%PHP%"=="php" if not exist "%PHP%" (echo PHP 8.1 or newer is needed, for example from XAMPP. & pause & exit /b 1)
start "" /b cmd /c "ping -n 3 127.0.0.1 >nul & start http://127.0.0.1:8108"
"%PHP%" -d extension=pdo_sqlite -S 127.0.0.1:8108 -t public
pause
