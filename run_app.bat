@echo off
echo Starting SmartFixLabs Server...
echo.

set "PHP_BIN=C:\Users\gamec\php-8.4.16-sqlsrv\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"

:: Clear caches to ensure latest config is loaded
call "%PHP_BIN%" artisan optimize:clear

echo.
echo Server starting at http://localhost:8000
echo Press Ctrl+C to stop.
echo.

:: Start Laravel Development Server
"%PHP_BIN%" artisan serve

pause
