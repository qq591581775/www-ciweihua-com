<script setup lang="ts">
import type { Quote } from '~/composables/useExchangeApi'
import { site } from '~/data/site'
import { fmtPrice } from '~/utils/format'

const props = defineProps<{
  market: Quote | null
  available: number
  holding: number
  isLoggedIn: boolean
}>()

const emit = defineEmits<{ submitted: [] }>()

const api = useExchangeApi()

const side = ref<'buy' | 'sell'>('buy')
const type = ref<'limit' | 'market'>('limit')
const price = ref('')
const qty = ref('')
const submitting = ref(false)
const message = ref('')
const error = ref('')

const feeRate = computed(() => props.market?.feeRate ?? 0.001)
const tickSize = computed(() => props.market?.tickSize ?? 0.01)
const minQty = computed(() => props.market?.minQty ?? 1)
const maxQty = computed(() => props.market?.maxQty ?? 99999)

const effectivePrice = computed(() => {
  if (type.value === 'market') return props.market?.last ?? 0
  return Number(price.value)
})

const amount = computed(() => {
  const count = Number(qty.value)
  if (!count || !effectivePrice.value) return 0
  return count * effectivePrice.value
})

const fee = computed(() => amount.value * feeRate.value)

const buyLimit = computed(() => {
  const unitPrice = effectivePrice.value * (1 + feeRate.value)
  if (!unitPrice) return 0
  return Math.floor(props.available / unitPrice)
})

const sellLimit = computed(() => Math.floor(props.holding))

const canSubmit = computed(
  () =>
    props.isLoggedIn &&
    Number(qty.value) > 0 &&
    (type.value === 'market' || Number(price.value) > 0),
)

watch(
  () => props.market?.last,
  (last) => {
    if (!last) return
    if (!price.value) price.value = fmtPrice(last)
  },
  { immediate: true },
)

const applyPercent = (ratio: number) => {
  const base = side.value === 'buy' ? buyLimit.value : sellLimit.value
  const next = Math.floor(base * ratio)
  qty.value = String(Math.max(0, next))
}

const switchSide = (next: 'buy' | 'sell') => {
  side.value = next
  message.value = ''
  error.value = ''
  qty.value = ''
}

const stepPrice = (direction: 1 | -1) => {
  const current = Number(price.value) || props.market?.last || 0
  const next = Math.max(tickSize.value, current + direction * tickSize.value)
  price.value = fmtPrice(next)
}

const submit = async () => {
  message.value = ''
  error.value = ''

  if (!props.isLoggedIn) {
    error.value = '请先登录再下单'
    return
  }
  if (!props.market) return

  const count = Number(qty.value)
  if (!Number.isInteger(count) || count < minQty.value || count > maxQty.value) {
    error.value = `数量需为 ${minQty.value}–${maxQty.value} 之间的整数`
    return
  }
  if (type.value === 'limit' && !(Number(price.value) > 0)) {
    error.value = '请输入委托价格'
    return
  }

  submitting.value = true
  try {
    const payload: Record<string, string | number> = {
      symbol: props.market.symbol,
      side: side.value,
      type: type.value,
      qty: count,
    }
    if (type.value === 'limit') payload.price = fmtPrice(Number(price.value))

    const result = await api.place(payload)
    message.value =
      result.status === 'filled'
        ? `已成交 ${result.filledQty} ${props.market.unit}，均价 ${fmtPrice(result.avgPrice)}`
        : '委托已挂出，价格触及时自动成交'
    qty.value = ''
    emit('submitted')
  } catch (err) {
    error.value = err instanceof Error ? err.message : '下单失败'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="panel trade-panel">
    <div class="panel-head">
      <h2>下单</h2>
      <span class="panel-hint">手续费 {{ (feeRate * 100).toFixed(1) }}%</span>
    </div>

    <div class="side-switch" role="tablist">
      <button type="button" :class="side === 'buy' ? 'active buy' : ''" @click="switchSide('buy')">
        买入
      </button>
      <button
        type="button"
        :class="side === 'sell' ? 'active sell' : ''"
        @click="switchSide('sell')"
      >
        卖出
      </button>
    </div>

    <div class="type-switch">
      <button type="button" :class="type === 'limit' ? 'active' : ''" @click="type = 'limit'">
        限价
      </button>
      <button type="button" :class="type === 'market' ? 'active' : ''" @click="type = 'market'">
        市价
      </button>
    </div>

    <label v-if="type === 'limit'" class="field">
      <span>委托价格（{{ site.currency }}）</span>
      <span class="stepper">
        <button type="button" aria-label="减少一个价位" @click="stepPrice(-1)">−</button>
        <input
          v-model="price"
          type="text"
          inputmode="decimal"
          :placeholder="fmtPrice(market?.last ?? 0)"
        />
        <button type="button" aria-label="增加一个价位" @click="stepPrice(1)">+</button>
      </span>
    </label>

    <label class="field">
      <span>数量（{{ market?.unit ?? '支' }}）</span>
      <input v-model="qty" type="text" inputmode="numeric" :placeholder="`最小 ${minQty}`" />
    </label>

    <div class="quick-row">
      <button
        v-for="ratio in [0.25, 0.5, 0.75, 1]"
        :key="ratio"
        type="button"
        @click="applyPercent(ratio)"
      >
        {{ ratio * 100 }}%
      </button>
    </div>

    <dl class="trade-summary">
      <div>
        <dt>可用</dt>
        <dd>{{ isLoggedIn ? fmtPrice(available) : '—' }} {{ site.currency }}</dd>
      </div>
      <div>
        <dt>{{ side === 'buy' ? '最多可买' : '可卖' }}</dt>
        <dd>
          {{ isLoggedIn ? (side === 'buy' ? buyLimit : sellLimit) : '—' }}
          {{ market?.unit ?? '支' }}
        </dd>
      </div>
      <div>
        <dt>预估金额</dt>
        <dd>{{ fmtPrice(amount) }}</dd>
      </div>
      <div>
        <dt>预估手续费</dt>
        <dd>{{ fmtPrice(fee) }}</dd>
      </div>
    </dl>

    <button
      v-if="isLoggedIn"
      type="button"
      class="submit-btn"
      :class="side"
      :disabled="!canSubmit || submitting"
      @click="submit"
    >
      {{ submitting ? '提交中…' : side === 'buy' ? '买入' : '卖出' }} {{ market?.name ?? '' }}
    </button>
    <NuxtLink v-else to="/login/" class="submit-btn login">登录后交易</NuxtLink>

    <p v-if="message" class="form-tip success">{{ message }}</p>
    <p v-if="error" class="form-tip error">{{ error }}</p>
  </div>
</template>
