<script setup lang="ts">
import type { Trade } from '~/composables/useExchangeApi'
import { fmtPrice } from '~/utils/format'

defineProps<{ trades: Trade[]; unit: string }>()
</script>

<template>
  <div class="panel trade-list">
    <div class="panel-head">
      <h2>最近成交</h2>
      <span class="panel-hint">实时撮合</span>
    </div>

    <div class="trade-head">
      <span>价格</span>
      <span class="num">数量（{{ unit }}）</span>
      <span class="num">时间</span>
    </div>

    <ul>
      <li v-for="item in trades" :key="item.id">
        <span class="trade-price" :class="item.side === 'buy' ? 'up' : 'down'">{{
          fmtPrice(item.price)
        }}</span>
        <span class="num muted">{{ item.qty }}</span>
        <span class="num muted">{{ item.time }}</span>
      </li>
      <li v-if="!trades.length" class="empty-row">暂无成交</li>
    </ul>
  </div>
</template>
