import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'

import StepBar from '@/components/step-bar/index.vue'
import type { StepItem } from '@/utils/stepBar'

interface StepBarProps {
    steps: (string | StepItem)[]
    active?: number
    clickable?: boolean
}

const factory = (props: StepBarProps) =>
    mount(StepBar, {
        props,
        global: { stubs: { Icon: true } }
    })

describe('step-bar', () => {
    it('按步骤数渲染节点与连接线', () => {
        const wrapper = factory({ steps: ['检查', '执行', '完成'] })
        expect(wrapper.findAll('.step-bar__item')).toHaveLength(3)
        expect(wrapper.findAll('.step-bar__line')).toHaveLength(2)
        expect(wrapper.text()).toContain('检查')
    })

    it('按 active 标注 done/current/todo', () => {
        const wrapper = factory({ steps: ['检查', '执行', '完成'], active: 1 })
        expect(wrapper.findAll('.is-done')).toHaveLength(1)
        expect(wrapper.findAll('.is-current')).toHaveLength(1)
        expect(wrapper.findAll('.is-todo')).toHaveLength(1)
    })

    it('支持对象形式步骤与描述文案', () => {
        const wrapper = factory({ steps: [{ title: '检查', description: '环境预检' }] })
        expect(wrapper.text()).toContain('环境预检')
    })

    it('clickable 时点击已完成步骤才 emit change', async () => {
        const wrapper = factory({ steps: ['检查', '执行', '完成'], active: 2, clickable: true })
        const items = wrapper.findAll('.step-bar__item')
        await items[0].trigger('click')
        await items[2].trigger('click')
        expect(wrapper.emitted('change')).toEqual([[0]])
    })

    it('非 clickable 时不响应点击', async () => {
        const wrapper = factory({ steps: ['检查', '执行'], active: 1 })
        await wrapper.findAll('.step-bar__item')[0].trigger('click')
        expect(wrapper.emitted('change')).toBeUndefined()
    })
})
