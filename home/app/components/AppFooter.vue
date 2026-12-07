<script setup lang="ts">
import { site } from '~/data/site'
import { markets } from '~/data/markets'

const year = new Date().getFullYear()
</script>

<template>
  <footer class="site-footer">
    <div class="footer-inner container">
      <div class="footer-brand">
        <NuxtLink to="/" class="brand" aria-label="刺猬花交易所首页">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path
                d="M12 20c-4.4 0-8-3.6-8-8 0-4.4 3.6-8 8-8 4.4 0 8 3.6 8 8 0 4.4-3.6 8-8 8Z"
                fill="currentColor"
                opacity=".16"
              />
              <path d="M12 5c3.9 0 7 3.1 7 7-3.9 0-7-3.1-7-7Z" fill="currentColor" />
              <path d="M12 12v6" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
          </span>
          <span class="brand-name">刺猬花交易所</span>
        </NuxtLink>
        <p>
          花材行情与撮合平台。12 个鲜切花品种实时报价，K 线与盘口公开，限价、市价委托由系统撮合。
          本站为模拟交易环境，不涉及真实花卉交割。
        </p>
      </div>

      <div class="footer-col">
        <h3>品种</h3>
        <NuxtLink
          v-for="item in markets.slice(0, 6)"
          :key="item.symbol"
          :to="`/exchange/${item.slug}/`"
        >
          {{ item.name }} {{ item.symbol }}
        </NuxtLink>
      </div>

      <div class="footer-col">
        <h3>账户</h3>
        <NuxtLink to="/login/">登录 / 注册</NuxtLink>
        <NuxtLink to="/assets/">我的资产</NuxtLink>
        <NuxtLink to="/orders/">我的委托</NuxtLink>
        <NuxtLink to="/about/">交易规则</NuxtLink>
        <a :href="`mailto:${site.email}`">{{ site.email }}</a>
      </div>
    </div>

    <div class="footer-bottom container">
      <p class="m-0">© {{ year }} {{ site.name }}</p>
      <p class="m-0">模拟交易 · 价格由系统行情引擎生成，不构成任何投资建议</p>
    </div>
  </footer>
</template>
