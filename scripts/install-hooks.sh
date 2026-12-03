#!/usr/bin/env bash
# 启用仓库内的 Git 钩子。core.hooksPath 是本机配置不入库，新克隆仓库需运行一次。
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"

git -C "$ROOT" config core.hooksPath .githooks
chmod +x "$ROOT/.githooks/pre-commit" "$ROOT/.githooks/pre-push"

echo "已启用本地钩子：pre-commit 快速校验，pre-push 完整校验"
