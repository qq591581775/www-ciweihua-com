#!/usr/bin/env bash
# 本地开发用 MySQL 隧道：把服务器 127.0.0.1:3306 映射到本机 13306
# 用法：
#   ./scripts/dev-db-tunnel.sh            # 前台运行，Ctrl+C 退出
#   ./scripts/dev-db-tunnel.sh --daemon   # 后台运行（日志在 /tmp/movesay-tunnel.log）
# 密码来源：优先环境变量 TUNNEL_PASSWORD，其次同目录 .db-tunnel.env 里的 TUNNEL_PASSWORD
set -u

HOST=${TUNNEL_HOST:-156.253.12.219}
SSH_PORT=${TUNNEL_SSH_PORT:-22017}
SSH_USER=${TUNNEL_USER:-root}
LOCAL_PORT=${TUNNEL_LOCAL_PORT:-13306}
REMOTE_HOST=${TUNNEL_REMOTE_HOST:-127.0.0.1}
REMOTE_PORT=${TUNNEL_REMOTE_PORT:-3306}

CONF="$(cd "$(dirname "$0")" && pwd)/.db-tunnel.env"
# shellcheck disable=SC1090
[ -f "$CONF" ] && . "$CONF"

PASS=${TUNNEL_PASSWORD:-}
if [ -z "$PASS" ]; then
  echo "缺少密码：请设置 TUNNEL_PASSWORD 或创建 $CONF" >&2
  exit 1
fi

if [ "${1:-}" = "--daemon" ]; then
  nohup "$0" >/tmp/movesay-tunnel.log 2>&1 &
  sleep 2
  echo "隧道已在后台启动，日志 /tmp/movesay-tunnel.log"
  exit 0
fi

echo "隧道: 本机 $LOCAL_PORT -> $SSH_USER@$HOST:$REMOTE_HOST:$REMOTE_PORT"
while true; do
  sshpass -p "$PASS" ssh -N \
    -p "$SSH_PORT" \
    -o StrictHostKeyChecking=no \
    -o UserKnownHostsFile=/dev/null \
    -o ServerAliveInterval=30 \
    -o ServerAliveCountMax=3 \
    -o ExitOnForwardFailure=yes \
    -L "${LOCAL_PORT}:${REMOTE_HOST}:${REMOTE_PORT}" \
    "${SSH_USER}@${HOST}"
  echo "[$(date '+%H:%M:%S')] 隧道断开，5 秒后重连" >&2
  sleep 5
done
