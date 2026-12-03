#!/usr/bin/env bash
# 站点健康检查：校验首页、关键页面与首个静态资源是否 200。
# 用法：SITE_URL=https://www.movesay.com/ WEB_ROOT=/path/www bash scripts/health-check.sh
set -u

# 读取部署配置：.deploy.env 不入库，分支、站点地址、钉钉机器人都在这里
_ENV_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ -f "$_ENV_ROOT/.deploy.env" ]; then
  set -a
  . "$_ENV_ROOT/.deploy.env"
  set +a
fi

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WEB_ROOT="${WEB_ROOT:-$ROOT/www}"
SITE_URL="${SITE_URL:?缺少 SITE_URL}"
BASE="${SITE_URL%/}"

# 部署未成功时跳过：避免旧版本仍能正常响应，被误判成部署通过
STATUS_FILE="${STATUS_FILE:-$WEB_ROOT/.deploy-status}"
if [ -f "$STATUS_FILE" ]; then
  STATE="$(awk 'NR==1{print $1}' "$STATUS_FILE" 2>/dev/null || true)"
  case "$STATE" in
    ''|1|ok) ;;
    *) echo "部署未成功（状态：${STATE}），跳过健康检查"; exit 0 ;;
  esac
fi


[ -f "$WEB_ROOT/index.html" ] || {
  echo "缺少静态产物 $WEB_ROOT/index.html"
  exit 1
}

health_paths=(/ /about/ /contact/ /sitemap.xml /robots.txt)
ASSET_PATH="$(grep -oE '(src|href)="[^"]+\.(js|css)"' "$WEB_ROOT/index.html" 2>/dev/null | head -1 | sed -E 's/^(src|href)="//; s/"$//')"
[ -n "$ASSET_PATH" ] && health_paths+=("$ASSET_PATH")

if ! command -v curl >/dev/null 2>&1; then
  echo '未安装 curl，跳过健康检查'
  exit 0
fi

health_fail=''
for path in "${health_paths[@]}"; do
  code="$(curl -s -o /dev/null -m 10 -w '%{http_code}' "$BASE$path" 2>/dev/null || echo 000)"
  [ "$code" = '200' ] || health_fail="$health_fail ${path}(${code})"
done

if [ -n "$health_fail" ]; then
  echo "$health_fail"
  exit 1
fi

# 构建号校验：确认线上跑的就是本次产物，而不是旧版本或另一份副本。
local_bid="$(grep -oE '_b=[0-9a-f]{16}' "$WEB_ROOT/index.html" 2>/dev/null | head -1 | cut -d= -f2)"
if [ -n "$local_bid" ]; then
  remote_bid=''
  for _ in 1 2 3; do
    remote_bid="$(curl -s -m 10 "$BASE/" 2>/dev/null | grep -oE '_b=[0-9a-f]{16}' | head -1 | cut -d= -f2)"
    [ "$remote_bid" = "$local_bid" ] && break
    sleep 3
  done
  if [ "$remote_bid" != "$local_bid" ]; then
    echo "构建号不一致：线上 ${remote_bid:-unknown}，本次产物 ${local_bid}（站点未生效或指向了旧目录）"
    exit 1
  fi
  echo "构建号一致：${local_bid}"
fi

echo "健康检查通过（${#health_paths[@]} 个地址）"
