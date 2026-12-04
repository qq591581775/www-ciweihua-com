#!/usr/bin/env bash
# 构建站点：home 前台 → www，admin 后台 → www/admin。
# 顺序必须是 home 在前、admin 在后：home 构建会清空站点根，后台最后落地才不会被删。
# 用法：bash scripts/build-site.sh；SKIP_INSTALL=1 可跳过依赖安装。
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WEB_ROOT="$ROOT/www"

has_script() { # $1=目录 $2=脚本名
  [ -f "$ROOT/$1/package.json" ] || return 1
  python3 - "$ROOT/$1/package.json" "$2" <<'PY'
import json, sys
with open(sys.argv[1], encoding='utf-8') as fh:
    data = json.load(fh)
sys.exit(0 if sys.argv[2] in data.get('scripts', {}) else 1)
PY
}

ensure_modules() { # $1=目录
  [ "${SKIP_INSTALL:-0}" = '1' ] && return 0
  [ -d "$ROOT/$1/node_modules" ] && return 0
  echo "==> 安装 $1 依赖"
  ( cd "$ROOT/$1" && { npm ci --no-audit --no-fund || npm install --no-audit --no-fund; } )
}

# ---------- 1. 前台 home ----------
HOME_DIR=""
for dir in home home/pc; do
  if [ -f "$ROOT/$dir/package.json" ]; then HOME_DIR="$dir"; break; fi
done
[ -n "$HOME_DIR" ] || { echo "缺少 home 目录"; exit 1; }

ensure_modules "$HOME_DIR"
echo "==> 构建前台 $HOME_DIR"
(
  cd "$ROOT/$HOME_DIR"
  if has_script "$HOME_DIR" build:site; then
    PRERENDER_HANZI=1 npm run build:site
  elif has_script "$HOME_DIR" build; then
    npm run build
  elif has_script "$HOME_DIR" generate; then
    npm run generate
  else
    echo "home 没有可用的构建脚本"; exit 1
  fi
)

# ---------- 2. 后台 admin ----------
if [ -f "$ROOT/admin/package.json" ]; then
  ensure_modules admin
  echo "==> 构建后台 admin（产物 → www/admin）"
  ( cd "$ROOT/admin" && npm run build )
fi

# ---------- 3. 运行期目录 ----------
mkdir -p "$WEB_ROOT/.well-known"
if [ -f "$WEB_ROOT/index.php" ]; then
  mkdir -p "$WEB_ROOT/uploads/sys"
fi

echo "构建完成：$WEB_ROOT"
[ -f "$WEB_ROOT/index.html" ] && echo "  前台：www/index.html"
[ -f "$WEB_ROOT/index.php" ] && echo "  入口：www/index.php"
[ -f "$WEB_ROOT/admin/index.html" ] && echo "  后台：www/admin/index.html"
exit 0

# ---------- 兜底：站点 favicon ----------
# 前台构建偶发会把 favicon.ico 漏在产物外（Nuxt 预渲染遇到自定义 publicDir 时），
# 这里以 home/public/favicon.ico 为准补一次，保证 www/favicon.ico 一定存在。
if [ ! -f "$WEB_ROOT/favicon.ico" ] && [ -f "$REPO_ROOT/home/public/favicon.ico" ]; then
  cp "$REPO_ROOT/home/public/favicon.ico" "$WEB_ROOT/favicon.ico"
  log "已补齐 favicon.ico"
fi
