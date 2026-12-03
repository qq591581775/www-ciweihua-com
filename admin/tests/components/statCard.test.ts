import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import StatCard from '@/components/stat-card/index.vue'
import type { StatTone } from '@/utils/statCard'

interface CardProps {
    label: string
    value?: string | number | null
    total?: string | number | null
    icon?: string
    tone?: StatTone
    index?: number
}

const factory = (props: CardProps) =>
    mount(StatCard, {
        props,
        global: { stubs: { Icon: true } }
    })

describe('stat-card', () => {
    it('渲染标签、数值与累计值', () => {
        const wrapper = factory({ label: '今日登录', value: 12, total: 345 })
        expect(wrapper.text()).toContain('今日登录')
        expect(wrapper.text()).toContain('12')
        expect(wrapper.text()).toContain('总：345')
    })

    it('空值显示 -，0 正常显示', () => {
        expect(factory({ label: '空', value: null }).text()).toContain('-')
        expect(factory({ label: '零', value: 0 }).text()).toContain('0')
    })

    it('按序号循环 5 种配色', () => {
        expect(factory({ label: 'a', index: 0 }).classes()).toContain('stat-card--primary')
        expect(factory({ label: 'b', index: 4 }).classes()).toContain('stat-card--info')
        expect(factory({ label: 'c', index: 5 }).classes()).toContain('stat-card--primary')
    })

    it('显式 tone 覆盖序号配色', () => {
        expect(factory({ label: 'a', index: 0, tone: 'danger' }).classes()).toContain('stat-card--danger')
    })

    it('传入图标时渲染图标节点', () => {
        const wrapper = factory({ label: 'a', icon: 'el-icon-User' })
        expect(wrapper.find('.stat-card__icon').exists()).toBe(true)
    })
})
