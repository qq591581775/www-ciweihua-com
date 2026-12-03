#!/usr/bin/env bash
# 部署入口：宝塔 WebHook 或服务器手动执行。逻辑全部在 scripts/deploy.sh。
set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

export SITE_URL="${SITE_URL:-https://www.ciweihua.com/}"

exec bash "$ROOT/scripts/deploy.sh" "$@"
