#!/usr/bin/env bash
# 部署：拉取 main、校验 www 产物、写入 www/.deploy-status。
# 只负责部署；健康检查与钉钉通知由 webhook.sh 分别调用 health-check.sh / notify.sh。
set -u

# 读取部署配置：.deploy.env 不入库，分支、站点地址、钉钉机器人都在这里
_ENV_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
if [ -f "$_ENV_ROOT/.deploy.env" ]; then
  set -a
  . "$_ENV_ROOT/.deploy.env"
  set +a
fi

SCRIPTS_DIR="${SCRIPTS_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)}"
REPO_ROOT="${REPO_DIR:-$(cd "$SCRIPTS_DIR/.." && pwd)}"
WEB_ROOT="${WEB_DIR:-$REPO_ROOT/www}"
SITE_URL="${SITE_URL:-https://$(basename "$REPO_ROOT")/}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
DEPLOY_SHA="${DEPLOY_SHA:-}"
STATUS_FILE="${STATUS_FILE:-$WEB_ROOT/.deploy-status}"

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

# ---------- 检查仓库和产物 ----------
[ -d "$REPO_ROOT/.git" ] || die "不是 Git 仓库：$REPO_ROOT"
cd "$REPO_ROOT" || die "无法进入仓库：$REPO_ROOT"

log "仓库：$REPO_ROOT"
log "站点根：$WEB_ROOT"
log "站点地址：$SITE_URL"

if [ ! -f "$WEB_ROOT/index.html" ]; then
  die "缺少静态产物 $WEB_ROOT/index.html，请在 home 下构建并提交 www/" \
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

# 旧版曾把状态文件写在站点根目录，部署前清掉这两个位置的遗留文件。
rm -f "$WEB_ROOT/.deploy-status" "$REPO_ROOT/.deploy-status" 2>/dev/null || true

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
AUTHOR="$(git log -1 --format='%an')"
COMMIT_DATE="$(git log -1 --format='%cd' --date=format:'%Y-%m-%d %H:%M')"
log "已拉取 ${DEPLOY_BRANCH} @ ${HASH}：${SUBJECT}"

mkdir -p "$WEB_ROOT/.well-known" 2>/dev/null || true

# ---------- 健康检查 ----------
# 已从部署流程剥离：webhook.sh 在部署成功后调用 scripts/health-check.sh

# ---------- 完成 ----------
DURATION=$(( $(date +%s) - START_TS ))
write_marker 1 "$HASH" "$DURATION"
log "部署完成：${HASH}，耗时 ${DURATION} 秒"
exit 0
