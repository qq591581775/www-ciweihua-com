<script setup lang="ts">
import { findMarketBySlug, markets, type MarketSeed } from '~/data/markets'
import { site } from '~/data/site'
import type { Depth, Kline, OrderItem, Position, Quote, Trade } from '~/composables/useExchangeApi'
import { PERIOD_LABELS, fmtAmount, fmtInt, fmtPct, fmtPrice, trendClass } from '~/utils/format'

const route = useRoute()
const api = useExchangeApi()
const auth = useAuth()

const slug = String(route.params.symbol || 'rose')
const seed = findMarketBySlug(slug) ?? (markets[0] as MarketSeed)

const quote = ref<Quote>({
  symbol: seed.symbol,
  name: seed.name,
  slug: seed.slug,
  unit: seed.unit,
  icon: seed.icon,
  last: seed.base,
  prevClose: seed.base,
  high: seed.base,
  low: seed.base,
  change: 0,
  changePct: 0,
  volume: 0,
  turnover: 0,
  tickSize: 0.01,
  minQty: 1,
  maxQty: 5000,
  feeRate: 0.001,
})

const depth = ref<Depth | null>(null)
const trades = ref<Trade[]>([])
const klines = ref<Kline[]>([])
const period = ref('1m')
const canvasRef = ref<HTMLCanvasElement | null>(null)

const positions = ref<Position[]>([])
const orders = ref<OrderItem[]>([])
const available = ref(0)
const panel = ref<'position' | 'order'>('position')

const holding = computed(
  () => positions.value.find((item) => item.symbol === seed.symbol)?.qty ?? 0,
)
const myOrders = computed(() => orders.value.filter((item) => item.symbol === seed.symbol))

useKlineChart(canvasRef, klines)

const loadMarket = async () => {
  try {
    const data = await api.detail(seed.symbol)
    quote.value = data.market
    depth.value = data.depth
    trades.value = data.trades
  } catch {
    // 保留上一帧行情
  }
}

const loadKlines = async () => {
  try {
    const data = await api.klines(seed.symbol, period.value, 140)
    klines.value = data.points
  } catch {
    // 图表保留上一帧
  }
}

const loadAccount = async () => {
  if (!auth.token.value) return
  try {
    const [summary, nextPositions, nextOrders] = await Promise.all([
      api.summary(),
      api.positions(),
      api.orders('all'),
    ])
    available.value = summary.available
    positions.value = nextPositions
    orders.value = nextOrders.filter((item) => item.status === 'open' || item.status === 'partial')
  } catch {
    // 令牌失效时按未登录处理
  }
}

const switchPeriod = async (next: string) => {
  period.value = next
  await loadKlines()
}

const cancelOrder = async (id: number) => {
  try {
    await api.cancel(id)
    await loadAccount()
  } catch {
    // 撤单失败保持原状，下次轮询会刷新
  }
}

const refreshAll = async () => {
  await loadAccount()
}

let marketTimer: ReturnType<typeof setInterval> | undefined
let accountTimer: ReturnType<typeof setInterval> | undefined

onMounted(async () => {
  auth.restore()
  await Promise.all([loadMarket(), loadKlines(), loadAccount()])
  marketTimer = setInterval(() => {
    loadMarket()
    loadKlines()
  }, 5000)
  accountTimer = setInterval(loadAccount, 8000)
})

onBeforeUnmount(() => {
  if (marketTimer) clearInterval(marketTimer)
  if (accountTimer) clearInterval(accountTimer)
})

usePageSeo({
  title: `${seed.name}（${seed.symbol}）实时行情与交易｜${site.name}`,
  description: `${seed.name}实时行情：最新价、涨跌幅、分时与日线 K 线、五档盘口和成交明细。${seed.intro} 支持限价、市价委托，${site.name}提供 ${site.currency} 体验金练习撮合交易。`,
  path: `/exchange/${seed.slug}/`,
  image: seed.icon,
  keywords: [
    `${seed.name}价格`,
    `${seed.name}行情`,
    `${seed.name}今日价`,
    '花材行情',
    '鲜花批发价',
  ],
  structuredData: [
    {
      '@type': 'Product',
      name: `${seed.name}（${seed.symbol}）`,
      description: seed.intro,
      image: `${site.url}${seed.icon}`,
      category: `鲜切花 / ${seed.family}`,
      offers: {
        '@type': 'Offer',
        priceCurrency: 'CNY',
        price: fmtPrice(quote.value.last),
        availability: 'https://schema.org/InStock',
        url: `${site.url}/exchange/${seed.slug}/`,
      },
    },
    {
      '@type': 'BreadcrumbList',
      itemListElement: [
        { '@type': 'ListItem', position: 1, name: '行情大厅', item: `${site.url}/` },
        {
          '@type': 'ListItem',
          position: 2,
          name: seed.name,
          item: `${site.url}/exchange/${seed.slug}/`,
        },
      ],
    },
  ],
})
</script>

<template>
  <div class="trade-page container">
    <nav class="crumb" aria-label="面包屑">
      <NuxtLink to="/">行情大厅</NuxtLink>
      <span aria-hidden="true">/</span>
      <span>{{ seed.name }}</span>
    </nav>

    <header class="trade-head">
      <div class="trade-title">
        <img :src="seed.icon" :alt="seed.name" width="48" height="48" class="symbol-icon lg" />
        <div>
          <h1>
            {{ seed.name }} <span class="symbol-code">{{ seed.symbol }}</span>
          </h1>
          <p class="muted">
            {{ seed.family }} · 计价单位：{{ seed.unit }} · 最小变动 {{ fmtPrice(quote.tickSize) }}
          </p>
        </div>
      </div>

      <div class="trade-price">
        <strong :class="trendClass(quote.changePct)">{{ fmtPrice(quote.last) }}</strong>
        <span :class="trendClass(quote.changePct)">
          {{ quote.change >= 0 ? '+' : '' }}{{ fmtPrice(quote.change) }} ·
          {{ fmtPct(quote.changePct) }}
        </span>
      </div>

      <dl class="trade-stats">
        <div>
          <dt>24h 最高</dt>
          <dd>{{ fmtPrice(quote.high) }}</dd>
        </div>
        <div>
          <dt>24h 最低</dt>
          <dd>{{ fmtPrice(quote.low) }}</dd>
        </div>
        <div>
          <dt>成交额</dt>
          <dd>{{ fmtAmount(quote.turnover) }}</dd>
        </div>
        <div>
          <dt>成交量</dt>
          <dd>{{ fmtInt(quote.volume) }}</dd>
        </div>
      </dl>
    </header>

    <div class="trade-grid">
      <div class="trade-main">
        <section class="panel chart-panel" aria-label="K 线图">
          <div class="chart-toolbar">
            <div class="period-tabs">
              <button
                v-for="(label, key) in PERIOD_LABELS"
                :key="key"
                type="button"
                :class="period === key ? 'active' : ''"
                @click="switchPeriod(key)"
              >
                {{ label }}
              </button>
            </div>
            <span class="muted small">价格由行情引擎每 5 秒推进，红涨绿跌</span>
          </div>
          <div class="chart-wrap">
            <canvas ref="canvasRef" role="img" :aria-label="`${seed.name} K 线图`" />
          </div>
        </section>

        <TradePanel
          :market="quote"
          :available="available"
          :holding="holding"
          :is-logged-in="auth.isLoggedIn.value"
          @submitted="refreshAll"
        />

        <section class="panel symbol-intro">
          <h2>{{ seed.name }}行情怎么看</h2>
          <p>{{ seed.intro }}</p>
          <p class="muted small">
            交易所的报价是模拟盘：以基准价 {{ fmtPrice(seed.base) }} 为中心波动，单日振幅受到约束。
            下单前先看盘口五档的挂单量，再看最近成交的价格分布，比盯一根 K 线更有用。
          </p>
        </section>
      </div>

      <aside class="trade-side">
        <OrderBook :depth="depth" :symbol="seed.symbol" />
        <TradeList :trades="trades" :unit="seed.unit" />

        <div class="panel guide-card">
          <h2>下单提示</h2>
          <ul>
            <li>限价单挂在盘口，价格触及时成交。</li>
            <li>市价单按下一条成交价立即成交。</li>
            <li>手续费 {{ (quote.feeRate * 100).toFixed(1) }}%，撮合时扣除。</li>
          </ul>
        </div>
      </aside>
    </div>

    <section class="panel account-panel" aria-label="我的持仓与委托">
      <div class="panel-head">
        <div class="panel-tabs">
          <button
            type="button"
            :class="panel === 'position' ? 'active' : ''"
            @click="panel = 'position'"
          >
            我的持仓 {{ positions.length }}
          </button>
          <button type="button" :class="panel === 'order' ? 'active' : ''" @click="panel = 'order'">
            当前委托 {{ myOrders.length }}
          </button>
        </div>
        <NuxtLink v-if="auth.isLoggedIn.value" to="/assets/" class="trade-link">全部资产</NuxtLink>
      </div>

      <template v-if="!auth.isLoggedIn.value">
        <p class="empty-row">
          登录后可以查看持仓、委托与盈亏。<NuxtLink to="/login/" class="trade-link"
            >去登录</NuxtLink
          >
        </p>
      </template>
      <template v-else>
        <PositionsTable v-if="panel === 'position'" :positions="positions" />
        <OrdersTable v-else :orders="myOrders" cancellable @cancel="cancelOrder" />
      </template>
    </section>
  </div>
</template>
