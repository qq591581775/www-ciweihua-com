<script setup lang="ts">
import { site } from '~/data/site'
import type { OrderItem } from '~/composables/useExchangeApi'

const api = useExchangeApi()
const auth = useAuth()

const tab = ref<'open' | 'history'>('open')
const orders = ref<OrderItem[]>([])
const loading = ref(false)

const load = async () => {
  if (!auth.token.value) return
  loading.value = true
  try {
    orders.value = await api.orders(tab.value)
  } catch {
    orders.value = []
  } finally {
    loading.value = false
  }
}

const switchTab = async (next: 'open' | 'history') => {
  tab.value = next
  await load()
}

const cancel = async (id: number) => {
  try {
    await api.cancel(id)
  } finally {
    await load()
  }
}

let timer: ReturnType<typeof setInterval> | undefined
onMounted(async () => {
  auth.restore()
  await load()
  timer = setInterval(load, 8000)
})
onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})

usePageSeo({
  title: `我的委托｜${site.name}`,
  description: '查看当前挂单与历史成交记录，支持按品种、方向与状态筛选，挂单可随时撤销。',
  path: '/orders/',
  keywords: ['委托记录', '挂单', '撤单'],
})
</script>

<template>
  <div class="section container">
    <nav class="crumb" aria-label="面包屑">
      <NuxtLink to="/">行情大厅</NuxtLink>
      <span aria-hidden="true">/</span>
      <span>我的委托</span>
    </nav>

    <h1>我的委托</h1>

    <div v-if="!auth.isLoggedIn.value" class="panel locked">
      <h2>登录后查看委托</h2>
      <p class="muted">挂单、成交与撤单记录都绑定账户。</p>
      <NuxtLink to="/login/" class="btn-primary">去登录</NuxtLink>
    </div>

    <section v-else class="panel">
      <div class="panel-head">
        <div class="panel-tabs">
          <button type="button" :class="tab === 'open' ? 'active' : ''" @click="switchTab('open')">
            当前委托
          </button>
          <button
            type="button"
            :class="tab === 'history' ? 'active' : ''"
            @click="switchTab('history')"
          >
            历史委托
          </button>
        </div>
        <span class="panel-hint">{{ loading ? '刷新中…' : `共 ${orders.length} 条` }}</span>
      </div>

      <OrdersTable :orders="orders" :cancellable="tab === 'open'" @cancel="cancel" />
    </section>
  </div>
</template>
