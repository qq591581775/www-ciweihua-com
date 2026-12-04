#!/usr/bin/env bash
# 本地门禁：工作区干净 → PHP 语法 → 三端单测 → 构建产物一致。
# pre-push 只跑快速校验，这个脚本用于推送前的人工确认或发布前检查。
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

echo "==> 工作区检查"
DIRTY="$(git status --porcelain --untracked-files=normal | sed '/^$/d')"
if [ -n "$DIRTY" ]; then
  echo "工作区存在未提交改动，先提交或 stash 后再跑本地门禁："
  printf '%s\n' "$DIRTY"
  exit 1
fi

echo "==> PHP 语法检查"
if command -v php >/dev/null 2>&1; then
  fail=0
  while IFS= read -r file; do
    php -l "$file" >/dev/null || { echo "语法错误：$file"; fail=1; }
  done < <(find server/app server/config server/route server/tools -name '*.php' 2>/dev/null)
  [ "$fail" -eq 0 ] && echo "PHP 语法通过"
else
  echo "未找到 php，跳过语法检查"
fi

echo "==> 完整校验"
bash scripts/ci.sh --full

echo "本地门禁通过"
