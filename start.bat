@echo off
rem Starts SchoolERP: backend (port 8002) and frontend (port 5173) in two windows.
rem Double-click this file, or run start.bat from anywhere. Close the two windows to stop.
set "ROOT=%~dp0"

start "SchoolERP backend" /d "%ROOT%backend" cmd /k php artisan serve --host=127.0.0.1 --port=8002
start "SchoolERP frontend" /d "%ROOT%frontend" cmd /k npm run dev

timeout /t 6 /nobreak >nul
start "" http://localhost:5173
