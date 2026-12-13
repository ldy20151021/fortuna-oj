@echo off
chcp 65001 >nul
title 土豆思维 OJ · 停止本地服务
set DISTRO=Ubuntu-22.04

echo 正在停止 OJ 服务（判题 / Nginx / PHP-FPM / MySQL）...
wsl -d %DISTRO% -- systemctl stop foj-judge.service
wsl -d %DISTRO% -- systemctl stop nginx
wsl -d %DISTRO% -- systemctl stop php8.1-fpm
wsl -d %DISTRO% -- systemctl stop mysql
echo 已停止。
pause
