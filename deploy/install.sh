#!/bin/bash
# 在一台全新的 WSL Ubuntu-22.04（root）里，从 dist/ 部署包一键还原本地 OJ。
# 用法：把整个 deploy/dist 目录拷到 WSL，cd 进去后 `bash install.sh`
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck disable=SC1090
. "$HERE/manifest.env"

export DEBIAN_FRONTEND=noninteractive

echo "==> [1/7] 安装系统依赖（nginx / PHP8.1 / MySQL / g++ / Python）..."
apt-get update -qq
apt-get install -y -qq \
  nginx php8.1-fpm php8.1-mysql mysql-server \
  python3 python3-pymysql g++ gcc build-essential curl tar

echo "==> [2/7] 初始化数据库 $DB_NAME ..."
mysql -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
mysql -uroot "$DB_NAME" < "$HERE/oj.sql"

echo "==> [3/7] 释放网站代码与题目数据 ..."
mkdir -p /var/www
tar xzf "$HERE/fortuna-oj-web.tar.gz" -C /var/www
tar xzf "$HERE/fortuna-oj-data.tar.gz" -C /var/www

echo "==> [4/7] 配置判题用户与基础设施 ..."
id -u "$JUDGE_USER" &>/dev/null || useradd -r -s /usr/sbin/nologin "$JUDGE_USER"
install -d -m 755 /etc/foj-judge
install -m 600 -o "$JUDGE_USER" -g "$JUDGE_USER" "$HERE/infra/dbpass" /etc/foj-judge/dbpass
install -m 755 "$HERE/infra/foj-judge.py" /usr/local/bin/foj-judge.py
install -m 644 "$HERE/infra/foj-judge.service" /etc/systemd/system/foj-judge.service
install -m 644 "$HERE/infra/nginx-fortuna-oj.conf" /etc/nginx/sites-available/fortuna-oj
rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/fortuna-oj /etc/nginx/sites-enabled/fortuna-oj

echo "==> [5/7] 改写本地站点地址为 $SITE_URL ..."
sed -i "s#\(\['base_url'\][[:space:]]*=[[:space:]]*\).*#\\1'$SITE_URL';#" \
  "$WEB_ROOT/overriding_config/local.php"

echo "==> [6/7] 设置目录权限 ..."
chown -R www-data:www-data "$WEB_ROOT"
chmod -R u+rwX,go+rX "$WEB_ROOT"
chown -R "$JUDGE_USER:$JUDGE_USER" "$DATA_ROOT/code"
chown -R www-data:www-data "$DATA_ROOT/data" "$DATA_ROOT/problem" "$DATA_ROOT/solution"
mkdir -p /var/lib/php/sessions
chmod 1733 /var/lib/php/sessions

echo "==> [7/7] 启用并启动服务 ..."
systemctl daemon-reload
systemctl enable --now mysql php8.1-fpm nginx foj-judge.service
nginx -t

echo
echo "============================================================"
echo " 部署完成，本地访问：$SITE_URL"
echo " 超级管理员：admin / 123456"
echo " 备用超管：  root / 123456"
echo " 支持语言：C / C++ / C++11 / C++14 / C++17（g++ 编译，兼容 Dev-C++ 源码）"
echo "============================================================"
