#!/usr/bin/env bash
# server 端依赖：vendor 不入库，按 composer.lock 安装。
# 由 webhook.sh 在 deploy.sh 之后调用；composer.json / composer.lock 未变化时直接跳过。
set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SERVER="$ROOT/server"
STAMP="$SERVER/vendor/.composer-stamp"

log() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }

if [ ! -f "$SERVER/composer.json" ]; then
  log "无 server/composer.json，跳过依赖安装"
  exit 0
fi

# PHP CLI：优先宝塔 8.x，其次 PATH 里的 php
PHP_BIN=""
for c in /www/server/php/82/bin/php /www/server/php/81/bin/php /www/server/php/80/bin/php; do
  if [ -x "$c" ]; then
    PHP_BIN="$c"
    break
  fi
done
[ -n "$PHP_BIN" ] || PHP_BIN="$(command -v php 2>/dev/null || true)"
if [ -z "$PHP_BIN" ]; then
  log "ERROR: 找不到 php 命令行，无法安装依赖"
  exit 1
fi

# Composer：项目内 phar > 系统 composer
COMPOSER=""
for c in "$SERVER/composer.phar" "$ROOT/composer.phar"; do
  if [ -f "$c" ]; then
    COMPOSER="$c"
    break
  fi
done
[ -n "$COMPOSER" ] || COMPOSER="$(command -v composer 2>/dev/null || true)"
if [ -z "$COMPOSER" ]; then
  log "ERROR: 找不到 composer，请先安装或放置 composer.phar"
  exit 1
fi

# phar 与 php 脚本一律用指定 php 执行，避免系统默认 php 版本与站点不一致
if head -c 300 "$COMPOSER" 2>/dev/null | head -n 1 | grep -qi php; then
  RUN=("$PHP_BIN" "$COMPOSER")
else
  RUN=("$COMPOSER")
fi

# 依赖指纹：composer.json + composer.lock
if command -v shasum >/dev/null 2>&1; then
  FP="$(cat "$SERVER/composer.json" "$SERVER/composer.lock" 2>/dev/null | shasum -a 256 | cut -d' ' -f1)"
else
  FP="$(cat "$SERVER/composer.json" "$SERVER/composer.lock" 2>/dev/null | sha256sum | cut -d' ' -f1)"
fi

if [ -n "$FP" ] && [ -f "$STAMP" ] && [ -f "$SERVER/vendor/autoload.php" ] &&
  [ "$(cat "$STAMP" 2>/dev/null)" = "$FP" ]; then
  log "依赖未变化（${FP:0:12}），跳过 composer install"
  exit 0
fi

log "安装依赖：$SERVER（php $("$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null || echo unknown)）"
cd "$SERVER" || {
  log "ERROR: 无法进入 $SERVER"
  exit 1
}

if command -v timeout >/dev/null 2>&1; then
  timeout 420 env COMPOSER_ALLOW_SUPERUSER=1 "${RUN[@]}" install \
    --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
else
  COMPOSER_ALLOW_SUPERUSER=1 "${RUN[@]}" install \
    --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-progress
fi
RC=$?

if [ "$RC" -ne 0 ]; then
  log "ERROR: composer install 失败（退出码 $RC）"
  exit "$RC"
fi

if [ ! -f "$SERVER/vendor/autoload.php" ]; then
  log "ERROR: composer install 完成但缺少 vendor/autoload.php"
  exit 1
fi

printf '%s\n' "$FP" >"$STAMP"
log "依赖安装完成（${FP:0:12}）"