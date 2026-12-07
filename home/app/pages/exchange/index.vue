<script setup lang="ts">
import { markets } from '~/data/markets'
import { site } from '~/data/site'

usePageSeo({
  title: `交易品种一览｜${site.name}`,
  description:
    '刺猬花交易所全部 12 个鲜切花品种：玫瑰、洋桔梗、郁金香、向日葵、绣球、百合、康乃馨、芍药、洋牡丹、满天星、小雏菊、尤加利叶，点击进入对应的交易终端。',
  path: '/exchange/',
  keywords: ['花材交易品种', '鲜花交易', '花材行情', '交易终端'],
})
</script>

<template>
  <div class="section container">
    <nav class="crumb" aria-label="面包屑">
      <NuxtLink to="/">行情大厅</NuxtLink>
      <span aria-hidden="true">/</span>
      <span>交易品种</span>
    </nav>

    <h1>交易品种</h1>
    <p class="muted">每个品种一个交易终端：K 线、盘口、下单、持仓与委托都在同一页。</p>

    <div class="symbol-grid">
      <NuxtLink
        v-for="item in markets"
        :key="item.symbol"
        :to="`/exchange/${item.slug}/`"
        class="symbol-card"
      >
        <img
          :src="item.icon"
          :alt="item.name"
          width="56"
          height="56"
          loading="lazy"
          class="symbol-icon"
        />
        <span class="symbol-card-text">
          <strong>{{ item.name }}</strong>
          <em>{{ item.symbol }} · {{ item.unit }} · 基准 {{ item.base.toFixed(2) }}</em>
        </span>
        <span class="symbol-card-arrow" aria-hidden="true">→</span>
      </NuxtLink>
    </div>
  </div>
</template>
