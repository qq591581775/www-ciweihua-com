<script setup lang="ts">
const route = useRoute()
const auth = useAuth()

const navItems = [
  { label: '行情大厅', path: '/' },
  { label: '交易', path: '/exchange/' },
  { label: '我的资产', path: '/assets/' },
  { label: '我的委托', path: '/orders/' },
  { label: '交易规则', path: '/about/' },
]

const isActive = (path: string) => {
  const pathname = route.path.endsWith('/') ? route.path : `${route.path}/`
  if (path === '/') return pathname === '/'
  if (path === '/exchange/') return pathname.startsWith('/exchange')
  return pathname.startsWith(path)
}

onMounted(() => auth.restore())
</script>

<template>
  <header class="site-header">
    <div class="header-inner container">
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
        <span class="brand-text">
          <span class="brand-name">刺猬花交易所</span>
          <span class="brand-en">ciweihua exchange</span>
        </span>
      </NuxtLink>

      <nav class="site-nav" aria-label="主导航">
        <NuxtLink
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          :class="isActive(item.path) ? 'active' : ''"
        >
          {{ item.label }}
        </NuxtLink>
      </nav>

      <div class="header-actions">
        <template v-if="auth.isLoggedIn.value">
          <NuxtLink to="/assets/" class="account-chip">
            <span class="account-avatar" aria-hidden="true">{{
              (auth.user.value?.nickname || '花').slice(0, 1)
            }}</span>
            <span class="account-name">{{ auth.user.value?.nickname || '我的账户' }}</span>
          </NuxtLink>
        </template>
        <template v-else>
          <NuxtLink to="/login/" class="btn-ghost">登录</NuxtLink>
          <NuxtLink to="/login/?mode=register" class="btn-primary">注册领体验金</NuxtLink>
        </template>
      </div>
    </div>
  </header>
</template>
