<script setup lang="ts">
import type { Quote } from '~/composables/useExchangeApi'
import { fmtPct, fmtPrice, trendClass } from '~/utils/format'

defineProps<{ quotes: Quote[] }>()
</script>

<template>
  <div class="ticker" aria-label="实时行情滚动条">
    <div class="ticker-track">
      <NuxtLink
        v-for="item in quotes"
        :key="item.symbol"
        :to="`/exchange/${item.slug}/`"
        class="ticker-item"
      >
        <span class="ticker-name">{{ item.name }}</span>
        <span class="ticker-price" :class="trendClass(item.changePct)">{{
          fmtPrice(item.last)
        }}</span>
        <span class="ticker-pct" :class="trendClass(item.changePct)">{{
          fmtPct(item.changePct)
        }}</span>
      </NuxtLink>
    </div>
  </div>
</template>
