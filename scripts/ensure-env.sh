#!/usr/bin/env bash
# 服务器环境自检与首次初始化：PHP/扩展、.env、Composer 依赖、数据库、运行目录。
# 首次部署或换机器时手动执行；日常部署由 webhook.sh 调 composer-install.sh 即可。
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# 服务器私有配置，不入库；本地可不创建
if [ -f "$ROOT/.deploy.env" ]; then
  set -a
  # shellcheck disable=SC1091
  . "$ROOT/.deploy.env"
  set +a
fi

PHP_BIN="${PHP_BIN:-php}"
DB_HOST="${DEPLOY_DB_HOST:-127.0.0.1}"
DB_PORT="${DEPLOY_DB_PORT:-3306}"
DB_NAME="${DEPLOY_DB_NAME:-www_ciweihua_com}"
DB_USER="${DEPLOY_DB_USER:-www_ciweihua_com}"
DB_PASS="${DEPLOY_DB_PASS:-}"
DB_INIT="${DEPLOY_DB_INIT:-0}"
RUN_USER="${DEPLOY_RUN_USER:-www}"
ADMIN_ACCOUNT="${DEPLOY_ADMIN_ACCOUNT:-admin}"
ADMIN_PASSWORD="${DEPLOY_ADMIN_PASSWORD:-dongshuo-123}"

fail() {
  echo "环境检查失败：$*" >&2
  exit 1
}

echo "==> 检查 PHP 与扩展"
command -v "$PHP_BIN" >/dev/null 2>&1 || fail "找不到 PHP，可设置 PHP_BIN"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' \
  || fail "PHP 版本低于 8.2，当前 $("$PHP_BIN" -r 'echo PHP_VERSION;')"
for ext in pdo_mysql mbstring curl openssl; do
  "$PHP_BIN" -m | grep -qi "^${ext}$" || fail "缺少 PHP 扩展：$ext"
done
echo "PHP $("$PHP_BIN" -r 'echo PHP_VERSION;')，扩展齐全"

echo "==> 检查 .env"
if [ ! -f server/.env ]; then
  [ -n "$DB_PASS" ] || fail "server/.env 不存在，且未提供 DEPLOY_DB_PASS，无法生成"
  cat > server/.env <<EOF
APP_DEBUG = false
DB_TYPE = mysql
DB_HOST = $DB_HOST
DB_PORT = $DB_PORT
DB_NAME = $DB_NAME
DB_USER = $DB_USER
DB_PASS = $DB_PASS
CACHE_DRIVER = redis
REDIS_HOST = 127.0.0.1
REDIS_PORT = 6379
REDIS_PREFIX = $DB_NAME:
EOF
  echo "已生成 server/.env"
else
  echo "server/.env 已存在"
fi

echo "==> 检查 Composer 依赖"
bash scripts/composer-install.sh || fail "Composer 依赖安装失败"

echo "==> 检查数据库"
ENV_DB_HOST="$(awk -F= '/^[[:space:]]*DB_HOST[[:space:]]*=/{gsub(/^[ \t]+|[ \t]+$/, "", $2); print $2; exit}' server/.env)"
ENV_DB_PORT="$(awk -F= '/^[[:space:]]*DB_PORT[[:space:]]*=/{gsub(/^[ \t]+|[ \t]+$/, "", $2); print $2; exit}' server/.env)"
ENV_DB_NAME="$(awk -F= '/^[[:space:]]*DB_NAME[[:space:]]*=/{gsub(/^[ \t]+|[ \t]+$/, "", $2); print $2; exit}' server/.env)"
ENV_DB_USER="$(awk -F= '/^[[:space:]]*DB_USER[[:space:]]*=/{gsub(/^[ \t]+|[ \t]+$/, "", $2); print $2; exit}' server/.env)"
ENV_DB_PASS="$(awk -F= '/^[[:space:]]*DB_PASS[[:space:]]*=/{sub(/^[ \t]*DB_PASS[ \t]*=[ \t]*/, ""); print; exit}' server/.env)"
DB_HOST="${ENV_DB_HOST:-$DB_HOST}"
DB_PORT="${ENV_DB_PORT:-$DB_PORT}"
DB_NAME="${ENV_DB_NAME:-$DB_NAME}"
DB_USER="${ENV_DB_USER:-$DB_USER}"
DB_PASS="${ENV_DB_PASS:-$DB_PASS}"

MYSQL=(mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "-p$DB_PASS" --default-character-set=utf8mb4)
"${MYSQL[@]}" -N -e "SELECT 1" "$DB_NAME" >/dev/null 2>&1 \
  || fail "无法连接数据库 $DB_NAME@$DB_HOST:$DB_PORT，请检查 server/.env 与数据库账号"

TABLE_COUNT="$("${MYSQL[@]}" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME' AND table_name='admin'")"
if [ "${TABLE_COUNT:-0}" = "0" ]; then
  if [ "$DB_INIT" = "1" ]; then
    echo "==> 首次初始化数据库"
    "${MYSQL[@]}" --force "$DB_NAME" < server/database/schema.sql
    echo "数据库初始化完成"
  else
    fail "数据库 $DB_NAME 还没有表；首次部署请设置 DEPLOY_DB_INIT=1"
  fi
else
  echo "数据库表已存在，跳过初始化"
fi

ADMIN_EXISTS="$("${MYSQL[@]}" -N "$DB_NAME" -e "SELECT COUNT(*) FROM admin WHERE username='$ADMIN_ACCOUNT'" 2>/dev/null || echo 0)"
if [ "${ADMIN_EXISTS:-0}" = "0" ]; then
  ADMIN_HASH="$("$PHP_BIN" -r "echo password_hash(getenv('ADMIN_PASSWORD'), PASSWORD_BCRYPT);" 2>/dev/null || true)"
  if [ -z "$ADMIN_HASH" ]; then
    ADMIN_HASH="$(ADMIN_PASSWORD="$ADMIN_PASSWORD" "$PHP_BIN" -r 'echo password_hash(getenv("ADMIN_PASSWORD"), PASSWORD_BCRYPT);')"
  fi
  "${MYSQL[@]}" "$DB_NAME" -e "INSERT INTO admin (nickname,username,password,status) VALUES ('超级管理员','$ADMIN_ACCOUNT','$ADMIN_HASH',1);" 2>/dev/null \
    && echo "已创建后台账号 $ADMIN_ACCOUNT"
fi

ROLE_MAPPED="$("${MYSQL[@]}" -N "$DB_NAME" -e "SELECT COUNT(*) FROM admin_role_map m JOIN admin a ON a.id=m.admin_id WHERE a.username='$ADMIN_ACCOUNT'" 2>/dev/null || echo 1)"
if [ "${ROLE_MAPPED:-1}" = "0" ]; then
  "${MYSQL[@]}" "$DB_NAME" -e "INSERT IGNORE INTO admin_role_map (admin_id, role_id) SELECT id,1 FROM admin WHERE username='$ADMIN_ACCOUNT';" 2>/dev/null \
    && echo "已为 $ADMIN_ACCOUNT 绑定运营管理员角色"
fi

echo "==> 检查运行目录"
mkdir -p server/runtime www/uploads/sys
chmod -R u+rwX server/runtime www/uploads
if [ "$(id -u)" = "0" ] && id "$RUN_USER" >/dev/null 2>&1; then
  chown -R "$RUN_USER:$RUN_USER" server/runtime www/uploads server/.env
  [ -d server/vendor ] && chown -R "$RUN_USER:$RUN_USER" server/vendor
fi

echo "环境检查通过"
