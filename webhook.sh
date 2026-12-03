#!/usr/bin/env bash
# Webhook 入口：GitHub 推送后由宝塔面板执行，只做编排，每步一行，具体逻辑在 scripts/ 下。

cd "$(dirname "${BASH_SOURCE[0]}")" || exit 1

# 站点地址：健康检查与钉钉通知共用，可被外部环境变量覆盖
export SITE_URL="${SITE_URL:-https://www.ciweihua.com/}"

# 部署：拉取 main、校验 www 产物、写入 www/.deploy-status
bash scripts/deploy.sh

# 验证：部署成功时检查线上首页、关键页面与静态资源
bash scripts/health-check.sh

# 通知：把本次部署结果推送到钉钉群
bash scripts/notify.sh