<script setup lang="ts">
import type { Quote } from '~/composables/useExchangeApi'
import { fmtAmount, fmtInt, fmtPct, fmtPrice, trendClass } from '~/utils/format'

defineProps<{ quotes: Quote[] }>()
</script>

<template>
  <div class="market-table" role="table" aria-label="花材行情列表">
    <div class="market-head" role="row">
      <span role="columnheader">品种</span>
      <span role="columnheader" class="num">最新价</span>
      <span role="columnheader" class="num">涨跌幅</span>
      <span role="columnheader" class="num wide-only">24h 最高 / 最低</span>
      <span role="columnheader" class="num wide-only">成交额</span>
      <span role="columnheader" class="num">成交量</span>
      <span role="columnheader" class="num action-col">操作</span>
    </div>

    <NuxtLink
      v-for="item in quotes"
      :key="item.symbol"
      :to="`/exchange/${item.slug}/`"
      class="market-row"
      role="row"
    >
      <span class="market-symbol" role="cell">
        <img
          :src="item.icon"
          :alt="item.name"
          class="symbol-icon"
          width="36"
          height="36"
          loading="lazy"
        />
        <span class="symbol-text">
          <strong>{{ item.name }}</strong>
          <em>{{ item.symbol }} / {{ item.unit }}</em>
        </span>
      </span>
      <span class="num price" :class="trendClass(item.changePct)" role="cell">{{
        fmtPrice(item.last)
      }}</span>
      <span class="num" role="cell">
        <span class="pct-pill" :class="trendClass(item.changePct)">{{
          fmtPct(item.changePct)
        }}</span>
      </span>
      <span class="num muted wide-only" role="cell"
        >{{ fmtPrice(item.high) }} / {{ fmtPrice(item.low) }}</span
      >
      <span class="num muted wide-only" role="cell">{{ fmtAmount(item.turnover) }}</span>
      <span class="num muted" role="cell">{{ fmtInt(item.volume) }}</span>
      <span class="num action-col" role="cell">
        <span class="trade-link">交易</span>
      </span>
    </NuxtLink>
  </div>
</template>
