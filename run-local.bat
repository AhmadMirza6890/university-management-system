@echo off
title AM University Full-Stack Server
color 0b
echo ==============================================================================
echo             AM UNIVERSITY MANAGEMENT SYSTEM - LOCAL FULL-STACK SERVER
echo ==============================================================================
echo.
echo Closing any previous PHP server instances...
taskkill /f /im php.exe >nul 2>&1

echo.
echo Starting Server on: http://localhost:8000
echo - Frontend:  http://localhost:8000/index.html
echo - Admission: http://localhost:8000/admissions.html
echo - Portal:    http://localhost:8000/portal-login.html
echo - Backend:   http://localhost:8000/index.php
echo.
echo Automatically opening admissions page in your browser...
start http://localhost:8000/admissions.html

echo.
echo Press Ctrl + C to stop the server anytime.
echo ==============================================================================
echo.

if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -S localhost:8000 router.php
) else (
    php -S localhost:8000 router.php
)

pause
