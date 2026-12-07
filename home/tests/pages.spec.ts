import { describe, expect, it } from 'vitest'
import { mountSuspended } from '@nuxt/test-utils/runtime'
import IndexPage from '~/pages/index.vue'
import AboutPage from '~/pages/about.vue'
import LoginPage from '~/pages/login.vue'
import ExchangeIndexPage from '~/pages/exchange/index.vue'

describe('行情大厅', () => {
  it('渲染标题、统计与十二个品种', async () => {
    const wrapper = await mountSuspended(IndexPage)

    expect(wrapper.find('h1').text()).toContain('行情')
    expect(wrapper.findAll('.market-row')).toHaveLength(12)
    expect(wrapper.find('.hero-stats').exists()).toBe(true)
  })

  it('提供进入交易终端与注册的入口', async () => {
    const wrapper = await mountSuspended(IndexPage)

    expect(wrapper.find('a[href="/exchange/rose/"]').exists()).toBe(true)
    expect(wrapper.find('a[href="/login/?mode=register"]').exists()).toBe(true)
  })
})

describe('交易品种页', () => {
  it('列出全部品种及交易入口', async () => {
    const wrapper = await mountSuspended(ExchangeIndexPage)

    expect(wrapper.find('h1').text()).toBe('交易品种')
    expect(wrapper.findAll('.symbol-card')).toHaveLength(12)
  })
})

describe('交易规则页', () => {
  it('包含说明段落与常见问题', async () => {
    const wrapper = await mountSuspended(AboutPage)

    expect(wrapper.find('h1').text()).toBe('交易规则')
    expect(wrapper.findAll('.rule-block').length).toBeGreaterThanOrEqual(5)
    expect(wrapper.findAll('.faq dt').length).toBe(5)
  })
})

describe('登录页', () => {
  it('默认展示登录表单并可切换到注册', async () => {
    const wrapper = await mountSuspended(LoginPage)

    expect(wrapper.find('h1').text()).toContain('账户')
    expect(wrapper.findAll('.field')).toHaveLength(2)

    await wrapper.findAll('.panel-tabs button')[1].trigger('click')
    expect(wrapper.findAll('.field')).toHaveLength(3)
  })
})
