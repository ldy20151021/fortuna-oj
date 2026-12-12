#!/bin/bash
# 在 WSL（Ubuntu-22.04，root）内运行：把当前 OJ 的代码、题目数据、数据库与判题配置打成本地部署包。
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DIST="$SCRIPT_DIR/dist"
mkdir -p "$DIST/infra"

WEB_ROOT=/var/www/fortuna-oj
DATA_ROOT=/var/www/fortuna-oj-data

echo "[1/5] 导出数据库 oj.sql ..."
mysqldump -uroot --single-transaction --routines --triggers --default-character-set=utf8mb4 oj > "$DIST/oj.sql"

echo "[2/5] 打包网站代码 ..."
tar czf "$DIST/fortuna-oj-web.tar.gz" \
  --exclude="$WEB_ROOT/application/logs/*" \
  --exclude="$WEB_ROOT/application/cache/*" \
  -C /var/www fortuna-oj

echo "[3/5] 打包题目 / 评测 / 用户代码数据 ..."
tar czf "$DIST/fortuna-oj-data.tar.gz" -C /var/www fortuna-oj-data

echo "[4/5] 收集判题与站点基础设施 ..."
cp /usr/local/bin/foj-judge.py "$DIST/infra/"
cp /etc/systemd/system/foj-judge.service "$DIST/infra/"
cp /etc/nginx/sites-enabled/fortuna-oj-8080 "$DIST/infra/nginx-fortuna-oj.conf"
install -m 600 /etc/foj-judge/dbpass "$DIST/infra/dbpass"

echo "[5/5] 写清单 manifest.env ..."
cat > "$DIST/manifest.env" <<'EOF'
DISTRO=Ubuntu-22.04
DB_NAME=oj
DB_USER=oj
DB_PASS=CHANGE_ME_DB_PASSWORD
WEB_ROOT=/var/www/fortuna-oj
DATA_ROOT=/var/www/fortuna-oj-data
JUDGE_USER=ojjudge
SITE_URL=http://127.0.0.1/
EOF

echo
echo "打包完成 -> $DIST"
ls -lh "$DIST"
