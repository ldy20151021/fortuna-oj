@echo off
chcp 65001 >nul
title 土豆思维 OJ · 本地一键启动
set DISTRO=Ubuntu-22.04
set URL=http://127.0.0.1/

echo ============================================
echo   土豆思维在线评测平台 · 本地一键启动
echo ============================================
echo.

echo [1/3] 启动后端服务（MySQL / PHP-FPM / Nginx / 判题）...
wsl -d %DISTRO% -- systemctl start mysql
wsl -d %DISTRO% -- systemctl start php8.1-fpm
wsl -d %DISTRO% -- systemctl start nginx
wsl -d %DISTRO% -- systemctl start foj-judge.service

echo [2/3] 等待站点就绪...
set TRIES=0
:wait
curl -fsS -o nul -m 2 %URL% >nul 2>&1
if %ERRORLEVEL%==0 goto :opened
set /a TRIES+=1
if %TRIES% GEQ 30 (
  echo.
  echo 启动超时：请打开 WSL 执行 `systemctl status mysql nginx php8.1-fpm foj-judge.service` 排查。
  pause
  exit /b 1
)
ping -n 2 127.0.0.1 >nul
goto :wait

:opened
echo [3/3] 打开浏览器...
start "" %URL%
echo.
echo 已在本地启动：%URL%
echo 后台服务运行在 WSL 中，关闭本窗口不影响站点。
echo 超级管理员：admin / 123456
echo 备用超管：root / 123456
echo.
pause
