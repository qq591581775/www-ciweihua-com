#!/usr/bin/env bash
# Webhook 入口：GitHub 推送后由宝塔面板执行，只做编排，每步一行，具体逻辑在 scripts/ 下。

cd "$(dirname "${BASH_SOURCE[0]}")" || exit 1

# 部署配置：域名、分支、钉钉机器人都放 .deploy.env（不入库），缺失时用脚本内默认值
if [ -f .deploy.env ]; then
  set -a
  . ./.deploy.env
  set +a
fi

# 站点地址：健康检查与钉钉通知共用，可被外部环境变量覆盖
export SITE_URL="${SITE_URL:-https://www.ciweihua.com/}"
STATUS_FILE="${STATUS_FILE:-$(pwd)/${STATUS_REL:-www/.deploy-status}}"
export STATUS_FILE

# 部署：拉取分支、校验站点入口、写入部署状态
DEPLOY_LOG="$(pwd)/.deploy.log"
: >"$DEPLOY_LOG"
bash scripts/deploy.sh 2>&1 | tee -a "$DEPLOY_LOG"
DEPLOY_RC=${PIPESTATUS[0]}

# 依赖：server 端 composer 依赖按锁文件安装（vendor 不入库）
if [ "${DEPLOY_RC:-0}" -eq 0 ]; then
  bash scripts/composer-install.sh 2>&1 | tee -a "$DEPLOY_LOG"
  COMPOSER_RC=${PIPESTATUS[0]}
  if [ "${COMPOSER_RC:-0}" -ne 0 ]; then
    DEPLOY_RC=$COMPOSER_RC
    echo "0 $(git rev-parse --short HEAD 2>/dev/null || echo unknown) $(date '+%Y-%m-%d %H:%M:%S')" >"$STATUS_FILE"
  fi
fi

# 验证：部署成功时检查线上首页、关键页面与静态资源
if [ "${DEPLOY_RC:-0}" -eq 0 ]; then
  bash scripts/health-check.sh 2>&1 | tee -a "$DEPLOY_LOG" ||
    echo "0 $(git rev-parse --short HEAD 2>/dev/null || echo unknown) $(date '+%Y-%m-%d %H:%M:%S')" >"$STATUS_FILE"
fi

# 通知：把本次部署结果推送到钉钉群
if [ "${DEPLOY_RC:-0}" -ne 0 ]; then
  DEPLOY_ERROR="$(grep -iE '失败|错误|error|fatal|no such|cannot|permission denied|not found' "$DEPLOY_LOG" | grep -vE '^==>|跳过健康检查' | tail -n 1 | cut -c1-200)"
  [ -z "$DEPLOY_ERROR" ] && DEPLOY_ERROR="$(grep -vE '^[[:space:]]*$' "$DEPLOY_LOG" | tail -n 1 | cut -c1-200)"
  export DEPLOY_ERROR
fi
bash scripts/notify.sh

# 退出码跟随状态文件，便于面板记为成功或失败
grep -qE '^(1|ok)([[:space:]]|$)' "$STATUS_FILE" 2>/dev/null || exit 1
