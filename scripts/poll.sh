#!/usr/bin/env bash
# 轮询部署：远端 main 与本地不一致时才调用 deploy.sh，无变更直接退出。
# 由 crontab 每分钟执行；仓库 Webhook 可用时走 webhook.sh，两者共用同一套部署逻辑。
set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT" || exit 1

BRANCH="${DEPLOY_BRANCH:-main}"

GIT_SSH_COMMAND="ssh -o ConnectTimeout=10 -o ServerAliveInterval=10 -o ServerAliveCountMax=3 -o BatchMode=yes"
export GIT_SSH_COMMAND

git fetch -q --prune origin "$BRANCH" 2>/dev/null || exit 0

LOCAL="$(git rev-parse HEAD 2>/dev/null || echo none)"
REMOTE="$(git rev-parse "origin/$BRANCH" 2>/dev/null || echo none)"
[ "$LOCAL" = "$REMOTE" ] && exit 0

echo "[poll] 检测到远端更新 ${LOCAL:0:7} -> ${REMOTE:0:7}"
exec bash "$ROOT/webhook.sh"
