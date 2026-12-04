#!/usr/bin/env bash
# 部署：拉取分支、可选构建、写入部署状态。
# 只负责部署；依赖安装、健康检查、钉钉通知由 webhook.sh 依次调用。
set -u

# 读取部署配置：.deploy.env 不入库，分支、站点地址、钉钉机器人都放这里
_ENV_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ -f "$_ENV_ROOT/.deploy.env" ]; then
  set -a
  . "$_ENV_ROOT/.deploy.env"
  set +a
fi

SCRIPTS_DIR="${SCRIPTS_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
REPO_ROOT="${REPO_DIR:-$(cd "$SCRIPTS_DIR/.." && pwd)}"
WEB_ROOT="${WEB_DIR:-$REPO_ROOT/www}"
SITE_URL="${SITE_URL:-https://www.movesay.com/}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
DEPLOY_SHA="${DEPLOY_SHA:-}"
DEPLOY_BUILD="${DEPLOY_BUILD:-0}"
STATUS_FILE="${STATUS_FILE:-$REPO_ROOT/${STATUS_REL:-www/.deploy-status}}"

START_TS=$(date +%s)
SITE_URL="${SITE_URL%/}/"
SITE_LABEL="${SITE_URL#*://}"
SITE_LABEL="${SITE_LABEL%/}"

log() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*"; }
fail() { log "ERROR: $*"; exit 1; }

write_marker() {
  mkdir -p "$(dirname "$STATUS_FILE")" 2>/dev/null || true
  printf '%s %s %s %s\n' "$1" "${2:-unknown}" "$(date '+%Y-%m-%d %H:%M:%S')" "${3:-}" \
    >"$STATUS_FILE" 2>/dev/null || log "WARN: 无法写入 $STATUS_FILE"
  # 状态文件落在站点根，收紧权限避免被外部直接读取（Nginx worker 读不到即返回 403）。
  chmod 600 "$STATUS_FILE" 2>/dev/null || true
}

die() {
  local reason="$1" hash="${2:-unknown}"
  write_marker 0 "$hash"
  fail "$reason"
}

# ---------- 检查仓库和入口 ----------
[ -d "$REPO_ROOT/.git" ] || die "不是 Git 仓库：$REPO_ROOT"
cd "$REPO_ROOT" || die "无法进入仓库：$REPO_ROOT"

log "仓库：$REPO_ROOT"
log "站点根：$WEB_ROOT"
log "站点地址：$SITE_URL"

# 静态站入口是 index.html，PHP 动态站入口是 index.php
if [ ! -f "$WEB_ROOT/index.html" ] && [ ! -f "$WEB_ROOT/index.php" ]; then
  die "缺少站点入口（www/index.html 或 www/index.php），请先在本地构建并提交 www/" \
    "$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
fi

# ---------- 拉取固定分支 ----------
# SSH 远程必须设置超时，避免网络抖动长期占用部署进程。
case "$(git remote get-url origin 2>/dev/null || true)" in
  git@*|ssh://*)
    export GIT_SSH_COMMAND="ssh -o ConnectTimeout=10 -o ServerAliveInterval=10 -o ServerAliveCountMax=3 -o BatchMode=yes"
    ;;
esac

run_git() {
  if command -v timeout >/dev/null 2>&1; then
    timeout 90 "$@"
  else
    "$@"
  fi
}

if [ -n "$DEPLOY_SHA" ]; then
  log "部署指定提交：$DEPLOY_SHA"
  if ! run_git git fetch -q --prune origin "+refs/heads/$DEPLOY_BRANCH:refs/remotes/origin/$DEPLOY_BRANCH"; then
    die "git fetch 失败或超时"
  fi
  git cat-file -e "${DEPLOY_SHA}^{commit}" 2>/dev/null || die "提交不存在：$DEPLOY_SHA"
  git merge-base --is-ancestor "$DEPLOY_SHA" "origin/$DEPLOY_BRANCH" \
    || die "提交不在 $DEPLOY_BRANCH 上：$DEPLOY_SHA"
  run_git git checkout -q --detach "$DEPLOY_SHA" \
    || die "无法切换到指定提交：$DEPLOY_SHA"
else
  CURRENT_BRANCH="$(git symbolic-ref --short HEAD 2>/dev/null || true)"
  if [ "$CURRENT_BRANCH" != "$DEPLOY_BRANCH" ]; then
    log "切换分支：${CURRENT_BRANCH:-detached} -> $DEPLOY_BRANCH"
    git checkout -q "$DEPLOY_BRANCH" || die "无法切换到分支 $DEPLOY_BRANCH"
  fi

  if ! run_git git fetch -q --prune origin; then
    die "git fetch 失败或超时"
  fi

  if ! run_git git merge -q --ff-only "origin/$DEPLOY_BRANCH"; then
    die "git merge 失败或超时"
  fi

  git branch --set-upstream-to="origin/$DEPLOY_BRANCH" "$DEPLOY_BRANCH" >/dev/null 2>&1 || true
fi

HASH="$(git rev-parse --short HEAD)"
SUBJECT="$(git log -1 --format='%s')"
log "已拉取 ${DEPLOY_BRANCH} @ ${HASH}：${SUBJECT}"

mkdir -p "$WEB_ROOT/.well-known" 2>/dev/null || true

# ---------- 数据库迁移 ----------
# server/scripts/migrate.php 幂等：补缺失的列与表、改名、补菜单，重复执行无副作用。
# 迁移失败不阻断部署（前端与代码已就位），只记一条 WARN，避免整站因库权限问题回滚。
MIGRATE_SCRIPT="$REPO_ROOT/server/scripts/migrate.php"
if [ -f "$MIGRATE_SCRIPT" ]; then
  PHP_BIN="${PHP_BIN:-/www/server/php/82/bin/php}"
  if [ ! -x "$PHP_BIN" ]; then
    PHP_BIN="$(command -v php 2>/dev/null || true)"
  fi
  if [ -n "$PHP_BIN" ]; then
    log "数据库迁移"
    "$PHP_BIN" "$MIGRATE_SCRIPT" || log "WARN: 数据库迁移失败，请检查 server/.env 与库权限"
    CLEAR_CACHE_SCRIPT="$REPO_ROOT/server/scripts/clear-auth-cache.php"
    if [ -f "$CLEAR_CACHE_SCRIPT" ]; then
      ( cd "$REPO_ROOT/server" && "$PHP_BIN" "$CLEAR_CACHE_SCRIPT" ) || log "WARN: 权限缓存清理失败，后台菜单可能延迟生效"
    fi
  else
    log "WARN: 未找到 php，跳过数据库迁移"
  fi
fi

# ---------- 伪静态：多应用前缀自动补齐 ----------
# 站点新增独立应用（如 wxapi）后，接口前缀没进 rewrite 规则会被 SPA 回退吃掉，
# 表现为 POST 返回 405。这里按 vhost 的 root 精确定位本站 rewrite 文件再改，找不到就不动。
ensure_app_prefix() {
  local app="$1"
  local vhost_dir="/www/server/panel/vhost/nginx"
  local rewrite_dir="/www/server/panel/vhost/rewrite"
  [ -d "$vhost_dir" ] || return 0
  [ -d "$rewrite_dir" ] || return 0

  local hit="" v
  for v in "$vhost_dir"/*.conf; do
    [ -f "$v" ] || continue
    if grep -q "root $WEB_ROOT;" "$v" 2>/dev/null; then
      hit="$(basename "$v" .conf)"
      break
    fi
  done
  [ -n "$hit" ] || return 0

  local rw="$rewrite_dir/$hit.conf"
  [ -f "$rw" ] || return 0
  grep -q "$app" "$rw" && return 0
  grep -q "location ~ \^/(adminapi|api)/" "$rw" || return 0

  sed -i "s#location ~ \^/(adminapi|api)/#location ~ ^/(adminapi|api|$app)/#" "$rw"
  if nginx -t >/dev/null 2>&1; then
    nginx -s reload >/dev/null 2>&1 && log "伪静态已补 /$app 前缀"
  else
    log "WARN: 伪静态改动后 nginx 检测失败，请手动检查 $rw"
  fi
}

[ -d "$REPO_ROOT/server/app/wxapi" ] && ensure_app_prefix wxapi
# 部分站点上线时还没接过后端（如静态站后来加 server），伪静态里没有接口规则，
# /adminapi 会被前端兜底吃掉返回 404 HTML。这里按 vhost 的 root 精确定位后补一条。
ensure_api_prefix() {
  local vhost_dir="/www/server/panel/vhost/nginx"
  local rewrite_dir="/www/server/panel/vhost/rewrite"
  [ -d "$vhost_dir" ] || return 0

  local hit="" v
  for v in "$vhost_dir"/*.conf; do
    [ -f "$v" ] || continue
    if grep -q "root $WEB_ROOT;" "$v" 2>/dev/null; then
      hit="$(basename "$v" .conf)"
      break
    fi
  done
  [ -n "$hit" ] || return 0

  local rw="$rewrite_dir/$hit.conf"
  grep -q "adminapi" "$rw" 2>/dev/null && return 0

  mkdir -p "$rewrite_dir"
  cat >> "$rw" <<'NGX'

# 后端接口（由部署脚本自动补齐）
location ~ ^/(adminapi|api)/ {
    try_files $uri /index.php?s=$uri&$args;
}
NGX

  if nginx -t >/dev/null 2>&1; then
    nginx -s reload >/dev/null 2>&1 && log "伪静态已补接口前缀"
  else
    log "WARN: 伪静态补充后 nginx 检测失败，请检查 $rw"
  fi
}

ensure_api_prefix

# ---------- 可选：服务器构建 ----------
# 默认用仓库里的 www 产物；DEPLOY_BUILD=1 时在服务器重新构建（需要 Node）
if [ "$DEPLOY_BUILD" = "1" ]; then
  log "服务器构建前端"
  bash "$SCRIPTS_DIR/build-site.sh" || die "前端构建失败" "$HASH"
fi

# ---------- 健康检查 ----------
# 已从部署流程剥离：webhook.sh 在部署成功后调用 scripts/health-check.sh

# ---------- 完成 ----------
DURATION=$(( $(date +%s) - START_TS ))
write_marker 1 "$HASH" "$DURATION"
log "部署完成：${HASH}，耗时 ${DURATION} 秒"
exit 0
