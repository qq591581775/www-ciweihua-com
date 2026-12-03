import { mount } from '@vue/test-utils'
import { ElRadioGroup } from 'element-plus'
import { nextTick } from 'vue'
import { describe, expect, it } from 'vitest'

import DateRadio from '@/components/date-radio/index.vue'
import { DATE_SHORTCUTS } from '@/utils/dateShortcuts'

const factory = (modelValue: number | null = null, props: Record<string, unknown> = {}) =>
    mount(DateRadio, {
        props: { modelValue, ...props }
    })

// 组件模板里的 el-radio-group 由测试环境的按需解析插件注入，
// 用组件名定位比按导入对象定位更稳（element-plus 与 element-plus/es 可能是不同引用）
const radioGroup = (wrapper: ReturnType<typeof factory>) =>
    wrapper.findComponent(ElRadioGroup).exists()
        ? wrapper.findComponent(ElRadioGroup)
        : wrapper.findComponent({ name: 'ElRadioGroup' })

describe('date-radio', () => {
    it('渲染默认快捷项', () => {
        const wrapper = factory()
        expect(wrapper.findAll('.el-radio-button')).toHaveLength(DATE_SHORTCUTS.length)
        expect(wrapper.text()).toContain('今天')
        expect(wrapper.text()).toContain('近 7 天')
    })

    it('选中快捷项时 emit 选中序号与格式化区间', async () => {
        const wrapper = factory()
        radioGroup(wrapper).vm.$emit('change', 0)
        await nextTick()

        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([0])
        const range = wrapper.emitted('change')?.[0]?.[0] as [string, string]
        expect(range).toHaveLength(2)
        expect(range[0]).toMatch(/^\d{4}-\d{2}-\d{2} 00:00:00$/)
        expect(range[1]).toMatch(/^\d{4}-\d{2}-\d{2} 23:59:59$/)
    })

    it('再次点击已选中项时取消并 emit null', async () => {
        const wrapper = factory(0)
        const buttons = wrapper.findAll('.el-radio-button')
        expect(buttons.length).toBeGreaterThan(0)
        await buttons[0].trigger('click')
        await nextTick()

        const changes = wrapper.emitted('change') ?? []
        expect(changes.at(-1)).toEqual([null])
        expect(wrapper.emitted('update:modelValue')?.at(-1)).toEqual([null])
    })

    it('支持自定义快捷项与格式', async () => {
        const wrapper = factory(null, {
            shortcuts: [
                {
                    text: '固定',
                    value: () => [new Date(2026, 0, 1), new Date(2026, 0, 2)] as [Date, Date]
                }
            ],
            format: 'YYYY/MM/DD'
        })
        expect(wrapper.findAll('.el-radio-button')).toHaveLength(1)

        radioGroup(wrapper).vm.$emit('change', 0)
        await nextTick()
        expect(wrapper.emitted('change')?.[0]).toEqual([['2026/01/01', '2026/01/02']])
    })
})
