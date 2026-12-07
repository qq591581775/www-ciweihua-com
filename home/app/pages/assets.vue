<script setup lang="ts">
import { site } from '~/data/site'
import type { AssetSummary, FundLog, Position } from '~/composables/useExchangeApi'
import { fmtAmount, fmtPrice, fmtSigned, trendClass } from '~/utils/format'

const api = useExchangeApi()
const auth = useAuth()

const summary = ref<AssetSummary | null>(null)
const positions = ref<Position[]>([])
const logs = ref<FundLog[]>([])
const error = ref('')

const load = async () => {
  if (!auth.token.value) return
  try {
    const [nextSummary, nextPositions, nextLogs] = await Promise.all([
      api.summary(),
      api.positions(),
      api.logs(20),
    ])
    summary.value = nextSummary
    positions.value = nextPositions
    logs.value = nextLogs
    error.value = ''
  } catch (err) {
    error.value = err instanceof Error ? err.message : '资产加载失败'
  }
}

let timer: ReturnType<typeof setInterval> | undefined
onMounted(async () => {
  auth.restore()
  await load()
  timer = setInterval(load, 10000)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

usePageSeo({
  title: `我的资产｜${site.name}`,
  description: '查看花材交易账户的总资产、可用资金、持仓市值、浮动盈亏与资金流水。',
  path: '/assets/',
  keywords: ['花材账户', '持仓', '资金流水'],
})
</script>

<template>
  <div class="section container">
    <nav class="crumb" aria-label="面包屑">
      <NuxtLink to="/">行情大厅</NuxtLink>
      <span aria-hidden="true">/</span>
      <span>我的资产</span>
    </nav>

    <h1>我的资产</h1>

    <div v-if="!auth.isLoggedIn.value" class="panel locked">
      <h2>登录后查看资产</h2>
      <p class="muted">
        账户资产、持仓与流水只对本人开放。还没有账户？注册即送 {{ fmtAmount(site.initialBalance) }}
        {{ site.currency }} 体验金。
      </p>
      <div class="hero-actions">
        <NuxtLink to="/login/" class="btn-primary">登录</NuxtLink>
        <NuxtLink to="/login/?mode=register" class="btn-ghost">注册</NuxtLink>
      </div>
    </div>

    <template v-else>
      <p v-if="error" class="form-tip error">{{ error }}</p>

      <dl class="asset-cards">
        <div>
          <dt>总资产（{{ site.currency }}）</dt>
          <dd>{{ fmtPrice(summary?.totalAssets) }}</dd>
          <span class="muted small">含持仓市值</span>
        </div>
        <div>
          <dt>可用资金</dt>
          <dd>{{ fmtPrice(summary?.available) }}</dd>
          <span class="muted small">冻结 {{ fmtPrice(summary?.frozen) }}</span>
        </div>
        <div>
          <dt>持仓市值</dt>
          <dd>{{ fmtPrice(summary?.marketValue) }}</dd>
          <span class="muted small">{{ positions.length }} 个品种</span>
        </div>
        <div>
          <dt>浮动盈亏</dt>
          <dd :class="trendClass(summary?.floatingPnl)">{{ fmtSigned(summary?.floatingPnl) }}</dd>
          <span class="muted small">已实现 {{ fmtSigned(summary?.realizedPnl) }}</span>
        </div>
      </dl>

      <section class="panel" aria-label="持仓明细">
        <div class="panel-head">
          <h2>持仓明细</h2>
          <NuxtLink to="/exchange/" class="trade-link">去交易</NuxtLink>
        </div>
        <PositionsTable :positions="positions" />
      </section>

      <section class="panel" aria-label="资金流水">
        <div class="panel-head">
          <h2>资金流水</h2>
          <span class="panel-hint">最近 20 条</span>
        </div>

        <ul class="log-list">
          <li v-for="item in logs" :key="item.id">
            <span class="log-type" :class="item.amount >= 0 ? 'up' : 'down'">
              {{
                item.type === 'grant'
                  ? '体验金'
                  : item.type === 'buy'
                    ? '买入'
                    : item.type === 'sell'
                      ? '卖出'
                      : '手续费'
              }}
            </span>
            <span class="log-remark">{{ item.remark }}</span>
            <span class="log-amount" :class="trendClass(item.amount)">{{
              fmtSigned(item.amount)
            }}</span>
            <span class="log-balance muted">余额 {{ fmtPrice(item.balance) }}</span>
            <span class="log-time muted small">{{ item.time }}</span>
          </li>
          <li v-if="!logs.length" class="empty-row">暂无流水。</li>
        </ul>
      </section>
    </template>
  </div>
</template>
