#!/usr/bin/env bash
# 本地 pre-push 与 GitHub Actions 共用的校验入口
#   bash scripts/ci.sh          # 快速：三个终端的单元测试 + 产物存在性（推送前跑这个）
#   bash scripts/ci.sh --full   # 完整：构建站点并校验 www 与源码一致（CI 上跑这个）
# 应急跳过本地校验：git push --no-verify
set -uo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
MODE="${1:-quick}"
FAILED=0

log() { printf '\n==> %s\n' "$*"; }

has_script() { # $1=目录 $2=脚本名
  [ -f "$ROOT/$1/package.json" ] || return 1
  python3 - "$ROOT/$1/package.json" "$2" <<'PY'
import json, sys
with open(sys.argv[1], encoding='utf-8') as fh:
    data = json.load(fh)
sys.exit(0 if sys.argv[2] in data.get('scripts', {}) else 1)
PY
}

fail() {
  echo "FAIL $*"
  FAILED=1
}

# ---------- 前端各终端单元测试 ----------
for dir in home home/pc admin; do
  has_script "$dir" test || continue
  log "$dir 单元测试"
  if has_script "$dir" typecheck; then
    ( cd "$ROOT/$dir" && npm run typecheck ) || fail "$dir 类型检查"
  fi
  (
    cd "$ROOT/$dir" || exit 1
    if [ ! -d node_modules ]; then
      echo "==> 安装依赖"
      npm ci --no-audit --no-fund || {
        echo "==> npm ci 未通过（锁文件缺少跨平台可选依赖），回退 npm install"
        npm install --no-audit --no-fund || exit 1
      }
    fi
    npm test
  ) || fail "$dir 单元测试"
done

# ---------- 服务端单元测试 ----------
if [ -d "$ROOT/server/tests" ]; then
  BOOT_REL="$(sed -n 's/.*bootstrap="\([^"]*\)".*/\1/p' "$ROOT/server/phpunit.xml" 2>/dev/null | head -1)"
  CASE_COUNT="$(find "$ROOT/server/tests" -name '*Test.php' ! -name 'SmokeTest.php' 2>/dev/null | wc -l | tr -d ' ')"
  if [ "${CASE_COUNT:-0}" -gt 0 ] \
    && [ -x "$ROOT/server/vendor/bin/phpunit" ] \
    && [ -f "$ROOT/server/.env" ] \
    && { [ -z "$BOOT_REL" ] || [ -f "$ROOT/server/$BOOT_REL" ]; }; then
    log "server PHPUnit"
    ( cd "$ROOT/server" && ./vendor/bin/phpunit --colors=never ) || fail "server PHPUnit"
  else
    echo "==> 跳过 PHPUnit（缺少用例、vendor、.env 或引导文件，改用冒烟测试兜底）"
  fi

  if [ -f "$ROOT/server/tests/SmokeTest.php" ]; then
    log "server 冒烟测试"
    php "$ROOT/server/tests/SmokeTest.php" || fail "server 冒烟测试"
  fi
fi

if [ "$FAILED" -ne 0 ]; then
  echo ""
  echo "==== 校验未通过，已阻止继续 ===="
  exit 1
fi

# ---------- 构建产物校验 ----------
if [ "$MODE" = "--full" ]; then
  BUILD_DIR=""
  for dir in home home/pc; do
    if has_script "$dir" build || has_script "$dir" generate; then
      BUILD_DIR="$dir"
      break
    fi
  done

  if [ -n "$BUILD_DIR" ]; then
    log "构建 $BUILD_DIR"
    if has_script "$BUILD_DIR" build:site; then
      ( cd "$ROOT/$BUILD_DIR" && PRERENDER_HANZI=1 npm run build:site )
    elif has_script "$BUILD_DIR" build; then
      ( cd "$ROOT/$BUILD_DIR" && npm run build )
    else
      ( cd "$ROOT/$BUILD_DIR" && npm run generate )
    fi || fail "构建 $BUILD_DIR"
  fi

  cd "$ROOT" || exit 1
  if [ -d www ]; then
    CHANGES="$(git status --porcelain -- www)"
    if [ -n "$CHANGES" ]; then
      echo "错误：www 与当前源码的构建结果不一致，请提交构建产物。"
      echo "$CHANGES" | head -20
      exit 1
    fi
    echo "==> www 与源码构建结果一致"
  fi
else
  if [ -f "$ROOT/www/index.html" ]; then
    echo "==> www 产物存在"
  elif [ -f "$ROOT/server/public/index.php" ]; then
    echo "==> 服务端入口存在"
  else
    echo "提示：未检测到 www 产物，跳过产物校验"
  fi
fi

log "校验通过"