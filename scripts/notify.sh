#!/usr/bin/env bash
# 钉钉通知：scripts/notify.sh "markdown 文本"
# 站点名由 SITE_URL 推导，也可用 SITE_LABEL 覆盖；未配置 webhook 时静默跳过。
set -u

TEXT="${1:-}"
DINGTALK_WEBHOOK="${DINGTALK_WEBHOOK:-https://oapi.dingtalk.com/robot/send?access_token=113088088be0af189659ec7d18ae32837dc65850408cc8201143db0bc73bb16a}"
DINGTALK_SECRET="${DINGTALK_SECRET:-SECa7b64cf44f2fb82d654b54a7a7e41caf0ef39025ff1c6158fb77b98d877fa800}"
SITE_URL="${SITE_URL:-https://www.movesay.com/}"

SITE_URL="${SITE_URL%/}/"
SITE_LABEL="${SITE_LABEL:-${SITE_URL#*://}}"
SITE_LABEL="${SITE_LABEL%/}"

# 不带参数时读 www/.deploy-status 自动生成消息，供 webhook.sh 直接调用
if [ -z "$TEXT" ]; then
  ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
  STATUS_FILE="${STATUS_FILE:-$ROOT/www/.deploy-status}"
  if [ -f "$STATUS_FILE" ]; then
    STATE="$(awk 'NR==1{print $1}' "$STATUS_FILE" 2>/dev/null || true)"
    HASH="$(awk 'NR==1{print $2}' "$STATUS_FILE" 2>/dev/null || true)"
    DURATION="$(awk 'NR==1{print $4}' "$STATUS_FILE" 2>/dev/null || true)"
    BRANCH="$(git -C "$ROOT" rev-parse --abbrev-ref HEAD 2>/dev/null || echo unknown)"
    SUBJECT="$(git -C "$ROOT" log -1 --format='%s' 2>/dev/null || true)"
    if [ "$STATE" = "1" ] || [ "$STATE" = "ok" ]; then
      TEXT="## ✅ ${SITE_LABEL} 部署成功

**分支** \`${BRANCH}\`

**提交** \`${HASH:-unknown}\` · ${SUBJECT}

**耗时** ${DURATION:-?} 秒

**访问** [${SITE_LABEL}](${SITE_URL})"
    else
      TEXT="## 🚨 ${SITE_LABEL} 部署失败

**提交** \`${HASH:-unknown}\`

**状态** ${STATE:-unknown}

请到宝塔「部署日志」查看详情"
    fi
  fi
fi

[ -n "$TEXT" ] || exit 0
[ -n "$DINGTALK_WEBHOOK" ] || exit 0

if ! command -v python3 >/dev/null 2>&1; then
  echo 'WARN: 未安装 python3，跳过钉钉通知'
  exit 0
fi

url="$DINGTALK_WEBHOOK"
if [ -n "$DINGTALK_SECRET" ]; then
  ts="$(python3 -c 'import time; print(int(time.time() * 1000))')"
  sign="$(DINGTALK_SECRET="$DINGTALK_SECRET" TS="$ts" python3 -c '
import base64, hashlib, hmac, os, urllib.parse
secret = os.environ["DINGTALK_SECRET"]
ts = os.environ["TS"]
digest = hmac.new(secret.encode(), (ts + "\n" + secret).encode(), hashlib.sha256).digest()
print(urllib.parse.quote(base64.b64encode(digest).decode()))
')"
  url="${url}&timestamp=${ts}&sign=${sign}"
fi

payload="$(DINGTALK_TEXT="$TEXT" SITE_LABEL="$SITE_LABEL" python3 -c '
import json, os
payload = {
    "msgtype": "markdown",
    "markdown": {
        "title": os.environ["SITE_LABEL"] + " 部署",
        "text": os.environ["DINGTALK_TEXT"],
    },
}
print(json.dumps(payload, ensure_ascii=False))
')"
[ -n "$payload" ] || exit 0

if ! response="$(curl -sS --connect-timeout 5 --max-time 10 -X POST "$url" \
  -H 'Content-Type: application/json' -d "$payload" 2>/dev/null)"; then
  echo 'WARN: 钉钉通知请求失败'
  exit 0
fi

echo "钉钉通知响应：${response:-空响应}"
