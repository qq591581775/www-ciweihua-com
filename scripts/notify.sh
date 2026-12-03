#!/usr/bin/env bash
# 钉钉通知：scripts/notify.sh "markdown 文本"
# 不带参数时读状态文件，自动生成“部署成功 / 部署失败”消息。
# 机器人地址与加签密钥来自仓库根的 .deploy.env（不入库）；未配置时静默跳过。
set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# 读取部署配置：域名、分支、钉钉机器人都在 .deploy.env 里
if [ -f "$ROOT/.deploy.env" ]; then
  set -a
  . "$ROOT/.deploy.env"
  set +a
fi

TEXT="${1:-}"
STATUS_FILE="${STATUS_FILE:-$ROOT/${STATUS_REL:-www/.deploy-status}}"
SITE_URL="${SITE_URL:-https://www.ciweihua.com/}"
SITE_URL="${SITE_URL%/}/"
SITE_LABEL="${SITE_LABEL:-${SITE_URL#*://}}"
SITE_LABEL="${SITE_LABEL%/}"

DINGTALK_WEBHOOK="${DINGTALK_WEBHOOK:-}"
DINGTALK_TOKEN="${DINGTALK_TOKEN:-}"
DINGTALK_SECRET="${DINGTALK_SECRET:-}"
if [ -z "$DINGTALK_WEBHOOK" ] && [ -n "$DINGTALK_TOKEN" ]; then
  DINGTALK_WEBHOOK="https://oapi.dingtalk.com/robot/send?access_token=${DINGTALK_TOKEN}"
fi

# 不带参数时按状态文件生成消息
if [ -z "$TEXT" ] && [ -f "$STATUS_FILE" ]; then
  STATE="$(awk 'NR==1{print $1}' "$STATUS_FILE" 2>/dev/null || true)"
  HASH="$(awk 'NR==1{print $2}' "$STATUS_FILE" 2>/dev/null || true)"
  DURATION="$(awk 'NR==1{print $4}' "$STATUS_FILE" 2>/dev/null || true)"
  BRANCH="$(git -C "$ROOT" rev-parse --abbrev-ref HEAD 2>/dev/null || echo unknown)"
  SUBJECT="$(git -C "$ROOT" log -1 --format='%s' 2>/dev/null || true)"
  if [ "$STATE" = "1" ] || [ "$STATE" = "ok" ]; then
    TEXT="## ✅ [${SITE_LABEL}](${SITE_URL}) 部署成功

**分支** \`${BRANCH}\`

**提交** \`${HASH:-unknown}\` · ${SUBJECT}

**耗时** ${DURATION:-?} 秒

**访问** [${SITE_LABEL}](${SITE_URL})"
  else
    TEXT="## 🚨 [${SITE_LABEL}](${SITE_URL}) 部署失败

**提交** \`${HASH:-unknown}\`

**状态** ${STATE:-unknown}

请到宝塔「部署日志」查看详情"
  fi
fi

[ -n "$TEXT" ] || exit 0
if [ -z "$DINGTALK_WEBHOOK" ]; then
  echo "提示：未在 .deploy.env 配置钉钉机器人，跳过通知"
  exit 0
fi

command -v python3 >/dev/null 2>&1 || { echo 'WARN: 缺少 python3，跳过钉钉通知'; exit 0; }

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
  sep='?'
  case "$url" in *\?*) sep='&' ;; esac
  url="${url}${sep}timestamp=${ts}&sign=${sign}"
fi

payload="$(DINGTALK_TEXT="$TEXT" SITE_LABEL="$SITE_LABEL" python3 -c '
import json, os
payload = {"msgtype": "markdown", "markdown": {"title": os.environ["SITE_LABEL"] + " 部署", "text": os.environ["DINGTALK_TEXT"]}}
print(json.dumps(payload, ensure_ascii=False))
')"
[ -n "$payload" ] || exit 0

if ! response="$(curl -sS --connect-timeout 5 --max-time 10 -X POST "$url" -H 'Content-Type: application/json' -d "$payload" 2>/dev/null)"; then
  echo 'WARN: 钉钉通知请求失败'
  exit 0
fi
echo "钉钉通知响应：${response:-空响应}"
