@echo off
setlocal
set "mypath=%~dp0"
set "output_dir=%mypath%build\js"
set "target_js=%mypath%..\src\hsmultishippingpro\views\js"

if not exist "%output_dir%\front.js" (
  echo Build file not found: "%output_dir%\front.js"
  echo Run 1_webpack.bat or "npm run build" first.
  pause
  exit /b 1
)

if not exist "%target_js%" mkdir "%target_js%"
cd /d "%target_js%"
if exist "front.js" del "front.js"
mklink /h "front.js" "%output_dir%\front.js"

echo.
echo .......................
echo .........DONE..........
echo .......................
echo.
pause
