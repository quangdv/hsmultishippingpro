@echo off
cd /d "%~dp0"
set "mypath=%cd%"
.\node_modules\.bin\webpack.cmd -w
