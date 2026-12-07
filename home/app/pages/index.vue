<script setup lang="ts">
import { markets } from '~/data/markets'
import { site } from '~/data/site'
import type { Quote } from '~/composables/useExchangeApi'
import { fmtAmount, fmtInt, fmtPct } from '~/utils/format'

const api = useExchangeApi()

const seedQuotes: Quote[] = markets.map((item) => ({
  symbol: item.symbol,
  name: item.name,
  slug: item.slug,
  unit: item.unit,
  icon: item.icon,
  last: item.base,
  prevClose: item.base,
  high: item.base,
  low: item.base,
  change: 0,
  changePct: 0,
  volume: 0,
  turnover: 0,
  tickSize: 0.01,
  minQty: 1,
  maxQty: 5000,
  feeRate: 0.001,
}))

const quotes = ref<Quote[]>(seedQuotes)
const stat = reactive({ count: markets.length, turnover: 0, up: 0, down: 0, flat: markets.length })
const filter = ref<'all' | 'up' | 'down'>('all')
const updatedAt = ref('')

const filtered = computed(() => {
  if (filter.value === 'up') return quotes.value.filter((item) => item.changePct > 0)
  if (filter.value === 'down') return quotes.value.filter((item) => item.changePct < 0)
  return quotes.value
})

const load = async () => {
  try {
    const data = await api.quotes()
    quotes.value = data.list
    Object.assign(stat, data.stat)
    const now = new Date()
    updatedAt.value = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}:${String(now.getSeconds()).padStart(2, '0')}`
  } catch {
    // 行情偶发失败时保留上一份快照，不清空表格
  }
}

let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  load()
  timer = setInterval(load, 5000)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

usePageSeo({
  title: `${site.name}｜花材实时行情、K 线与撮合交易`,
  description:
    '刺猬花交易所提供玫瑰、洋桔梗、郁金香等 12 个鲜切花品种的实时行情：最新价、涨跌幅、成交额、K 线与五档盘口，支持限价与市价委托，新账户赠送 10 万花币体验金。',
  path: '/',
  keywords: ['花材行情', '鲜花价格', '花材交易所', '玫瑰价格', '鲜切花行情', '花卉撮合'],
})
</script>

<template>
  <div class="home">
    <MarketTicker :quotes="quotes" />

    <section class="hero container">
      <div class="hero-copy">
        <p class="eyebrow">花材行情 · 撮合交易</p>
        <h1>把花材的行情，<br />做成一张随时能看的盘口</h1>
        <p class="hero-lead">
          12 个鲜切花品种，价格每 5 秒推进一次，K 线、盘口、成交明细全部公开。 注册即送
          {{ fmtInt(site.initialBalance) }} {{ site.currency }} 体验金，用来练手、验证判断。
        </p>
        <div class="hero-actions">
          <NuxtLink to="/exchange/rose/" class="btn-primary lg">进入交易终端</NuxtLink>
          <NuxtLink to="/login/?mode=register" class="btn-ghost lg">注册领体验金</NuxtLink>
        </div>
      </div>

      <dl class="hero-stats">
        <div>
          <dt>今日成交额</dt>
          <dd>{{ fmtAmount(stat.turnover) }}</dd>
        </div>
        <div>
          <dt>上涨 / 下跌</dt>
          <dd>
            <span class="up">{{ stat.up }}</span> / <span class="down">{{ stat.down }}</span>
          </dd>
        </div>
        <div>
          <dt>交易品种</dt>
          <dd>{{ stat.count }}</dd>
        </div>
        <div>
          <dt>行情刷新</dt>
          <dd class="mono">{{ updatedAt || '每 5 秒' }}</dd>
        </div>
      </dl>
    </section>

    <section class="section container" aria-labelledby="market-title">
      <div class="section-head">
        <div>
          <h2 id="market-title">行情大厅</h2>
          <p class="muted">按涨跌幅排序查看，点击品种进入交易终端。</p>
        </div>
        <div class="filter-tabs" role="tablist">
          <button type="button" :class="filter === 'all' ? 'active' : ''" @click="filter = 'all'">
            全部 {{ stat.count }}
          </button>
          <button type="button" :class="filter === 'up' ? 'active up' : ''" @click="filter = 'up'">
            上涨 {{ stat.up }}
          </button>
          <button
            type="button"
            :class="filter === 'down' ? 'active down' : ''"
            @click="filter = 'down'"
          >
            下跌 {{ stat.down }}
          </button>
        </div>
      </div>

      <MarketTable :quotes="filtered" />
    </section>

    <section class="section features container" aria-label="平台能力">
      <article class="feature-card">
        <h3>真实撮合，不是贴图</h3>
        <p>
          限价委托按价格条件撮合，市价委托立即成交；成交后余额、持仓成本、浮动盈亏同步更新，
          每一笔资金变动都写进流水。
        </p>
      </article>
      <article class="feature-card">
        <h3>行情有涨有跌</h3>
        <p>
          价格由带均值回归的随机游走引擎生成，每次推进都会写入 1 分钟到日线的 K 线，
          也会向基准价缓慢回归，不会无限跑飞。
        </p>
      </article>
      <article class="feature-card">
        <h3>公开规则，随时复盘</h3>
        <p>
          手续费 0.1%、最小下单量、涨跌停区间全部写在
          <NuxtLink to="/about/">交易规则</NuxtLink> 里，盘口与成交明细实时可查。
        </p>
      </article>
    </section>

    <section class="section seo-block container" aria-labelledby="about-market">
      <h2 id="about-market">这些品种的价格是怎么来的</h2>
      <p>
        玫瑰、洋桔梗、郁金香、向日葵、绣球、百合、康乃馨、芍药、洋牡丹、满天星、小雏菊、尤加利叶，
        覆盖了国内花店最常采购的十二个品类。交易所给每个品种设一个基准价，
        价格围绕基准价波动，并受到当日高低点、成交量与撮合深度的约束，用来模拟真实花市的日内节奏。
      </p>
      <ul class="symbol-links">
        <li v-for="item in markets" :key="item.symbol">
          <NuxtLink :to="`/exchange/${item.slug}/`">
            {{ item.name }}行情
            <span class="muted">{{
              fmtPct(quotes.find((q) => q.symbol === item.symbol)?.changePct ?? 0)
            }}</span>
          </NuxtLink>
        </li>
      </ul>
    </section>
  </div>
</template>
