#!/usr/bin/env bash
# 单元测试覆盖率检查：PCOV 驱动跑 PHPUnit，生成报告并校验行覆盖率阈值
#
# 用法：tools/coverage.sh [最低行覆盖率百分比，默认 50]
# 报告输出：tests/coverage/summary.txt（文本）/ clover.xml（CI 用）/ html/（浏览器查看）

set -euo pipefail

cd "$(dirname "$0")/.."

MIN_COVERAGE="${1:-50}"
PCOV_SO="tools/pcov/pcov.so"

PHP_ARGS=()
if php -m | grep -qi '^pcov$'; then
    :
elif [ -f "$PCOV_SO" ]; then
    PHP_ARGS=(-d "extension=$PWD/$PCOV_SO")
elif php -m | grep -qi '^xdebug$'; then
    PHP_ARGS=(-d xdebug.mode=coverage)
else
    cat >&2 <<'EOF'
[coverage] 未找到覆盖率驱动（pcov / xdebug），也无法加载 tools/pcov/pcov.so
[coverage] 本机重新编译 PCOV：
    cd /tmp && pecl download pcov && tar xzf pcov-*.tgz && cd pcov-*/ \
      && phpize && ./configure && make \
      && cp modules/pcov.so <项目根>/tools/pcov/pcov.so
EOF
    exit 2
fi

mkdir -p tests/coverage

php "${PHP_ARGS[@]}" vendor/bin/phpunit \
    --coverage-text=tests/coverage/summary.txt \
    --coverage-clover=tests/coverage/clover.xml \
    --coverage-html=tests/coverage/html

php tools/coverage-check.php tests/coverage/clover.xml "$MIN_COVERAGE"
