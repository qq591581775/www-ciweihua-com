<script setup lang="ts">
import type { Depth } from '~/composables/useExchangeApi'
import { fmtPrice } from '~/utils/format'

const props = defineProps<{ depth: Depth | null; symbol: string }>()

const maxQty = computed(() => {
  if (!props.depth) return 1
  const all = [...props.depth.asks, ...props.depth.bids].map((level) => level.qty)
  return Math.max(1, ...all)
})

const asks = computed(() => [...(props.depth?.asks ?? [])].reverse())
</script>

<template>
  <div class="panel order-book">
    <div class="panel-head">
      <h2>盘口五档</h2>
      <span class="panel-hint">{{ symbol }}</span>
    </div>

    <div class="book-head">
      <span>价格</span>
      <span class="num">数量</span>
    </div>

    <ul class="book-list asks">
      <li v-for="level in asks" :key="`a-${level.price}`">
        <span class="book-bar ask" :style="{ width: `${(level.qty / maxQty) * 100}%` }" />
        <span class="book-price down">{{ fmtPrice(level.price) }}</span>
        <span class="book-qty num">{{ level.qty }}</span>
      </li>
    </ul>

    <div class="book-last">
      <strong>{{ fmtPrice(depth?.last ?? 0) }}</strong>
      <span>最新成交价</span>
    </div>

    <ul class="book-list bids">
      <li v-for="level in depth?.bids ?? []" :key="`b-${level.price}`">
        <span class="book-bar bid" :style="{ width: `${(level.qty / maxQty) * 100}%` }" />
        <span class="book-price up">{{ fmtPrice(level.price) }}</span>
        <span class="book-qty num">{{ level.qty }}</span>
      </li>
    </ul>
  </div>
</template>
