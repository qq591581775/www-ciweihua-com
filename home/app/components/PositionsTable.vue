<script setup lang="ts">
import type { Position } from '~/composables/useExchangeApi'
import { fmtPct, fmtPrice, fmtSigned, trendClass } from '~/utils/format'
import { findMarketBySymbol } from '~/data/markets'

defineProps<{ positions: Position[] }>()
</script>

<template>
  <div class="data-table">
    <div class="data-head">
      <span>品种</span>
      <span class="num">持仓</span>
      <span class="num">成本价</span>
      <span class="num">最新价</span>
      <span class="num">市值</span>
      <span class="num">浮动盈亏</span>
      <span class="num wide-only">已实现</span>
      <span class="num action-col" />
    </div>

    <div v-for="item in positions" :key="item.symbol" class="data-row">
      <span class="cell-symbol">
        <strong>{{ item.name }}</strong>
        <em>{{ item.symbol }}</em>
      </span>
      <span class="num">{{ item.qty }} {{ item.unit }}</span>
      <span class="num">{{ fmtPrice(item.avgPrice) }}</span>
      <span class="num" :class="trendClass(item.changePct)">{{ fmtPrice(item.last) }}</span>
      <span class="num">{{ fmtPrice(item.marketValue) }}</span>
      <span class="num" :class="trendClass(item.floatingPnl)">
        {{ fmtSigned(item.floatingPnl) }}
        <em>({{ fmtPct(item.floatingPct) }})</em>
      </span>
      <span class="num wide-only" :class="trendClass(item.realizedPnl)">{{
        fmtSigned(item.realizedPnl)
      }}</span>
      <span class="num action-col">
        <NuxtLink
          :to="`/exchange/${findMarketBySymbol(item.symbol)?.slug ?? item.symbol.toLowerCase()}/`"
          class="trade-link"
        >
          交易
        </NuxtLink>
      </span>
    </div>

    <p v-if="!positions.length" class="empty-row">暂无持仓，去行情大厅挑一个品种试试。</p>
  </div>
</template>
