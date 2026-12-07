<script setup lang="ts">
import { site } from '~/data/site'

const route = useRoute()
const auth = useAuth()

const mode = ref<'login' | 'register'>(route.query.mode === 'register' ? 'register' : 'login')
const account = ref('')
const password = ref('')
const confirm = ref('')
const submitting = ref(false)
const error = ref('')

const switchMode = (next: 'login' | 'register') => {
  mode.value = next
  error.value = ''
}

const submit = async () => {
  error.value = ''

  if (!/^[A-Za-z0-9]{3,12}$/.test(account.value)) {
    error.value = '账号需为 3–12 位字母或数字'
    return
  }
  if (password.value.length < 6 || password.value.length > 20) {
    error.value = '密码需为 6–20 位'
    return
  }
  if (mode.value === 'register' && password.value !== confirm.value) {
    error.value = '两次输入的密码不一致'
    return
  }

  submitting.value = true
  try {
    if (mode.value === 'register') {
      await auth.register(account.value, password.value)
    }
    await auth.login(account.value, password.value)
    await navigateTo('/assets/')
  } catch (err) {
    error.value = err instanceof Error ? err.message : '操作失败，请稍后重试'
  } finally {
    submitting.value = false
  }
}

usePageSeo({
  title: `登录 / 注册｜${site.name}`,
  description: `登录刺猬花交易所，管理持仓与委托；新账户注册即送 ${site.initialBalance} ${site.currency} 体验金，用于练习花材行情交易。`,
  path: '/login/',
  keywords: ['花材交易登录', '模拟交易账户', '体验金'],
})
</script>

<template>
  <div class="auth-page container">
    <section class="auth-copy">
      <h1>一个账户，<br />盯住十二个品种的盘口</h1>
      <p>
        注册后系统自动开立交易账户，并赠送 {{ site.initialBalance.toLocaleString('zh-CN') }}
        {{ site.currency }} 体验金。限价挂单、市价成交、持仓盈亏全部按真实撮合逻辑结算。
      </p>
      <ul>
        <li>行情每 5 秒推进，K 线覆盖分时到日线</li>
        <li>手续费 {{ (0.1).toFixed(1) }}%，按成交金额收取</li>
        <li>账户资金、持仓与流水全部可查</li>
      </ul>
    </section>

    <section class="auth-card panel">
      <div class="panel-tabs">
        <button
          type="button"
          :class="mode === 'login' ? 'active' : ''"
          @click="switchMode('login')"
        >
          登录
        </button>
        <button
          type="button"
          :class="mode === 'register' ? 'active' : ''"
          @click="switchMode('register')"
        >
          注册
        </button>
      </div>

      <form class="auth-form" @submit.prevent="submit">
        <label class="field">
          <span>账号</span>
          <input
            v-model.trim="account"
            type="text"
            autocomplete="username"
            placeholder="3–12 位字母或数字"
          />
        </label>

        <label class="field">
          <span>密码</span>
          <input
            v-model="password"
            type="password"
            :autocomplete="mode === 'login' ? 'current-password' : 'new-password'"
            placeholder="6–20 位，字母与数字组合"
          />
        </label>

        <label v-if="mode === 'register'" class="field">
          <span>确认密码</span>
          <input
            v-model="confirm"
            type="password"
            autocomplete="new-password"
            placeholder="再输入一次"
          />
        </label>

        <p v-if="error" class="form-tip error">{{ error }}</p>

        <button type="submit" class="submit-btn buy" :disabled="submitting">
          {{ submitting ? '处理中…' : mode === 'login' ? '登录' : '注册并登录' }}
        </button>

        <p class="muted small">
          {{ mode === 'login' ? '还没有账号？' : '已有账号？' }}
          <button
            type="button"
            class="link-btn"
            @click="switchMode(mode === 'login' ? 'register' : 'login')"
          >
            {{ mode === 'login' ? '立即注册' : '直接登录' }}
          </button>
        </p>
      </form>
    </section>
  </div>
</template>
