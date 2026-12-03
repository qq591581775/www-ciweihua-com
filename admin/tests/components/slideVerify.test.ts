import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import SlideVerify from '@/components/slide-verify/index.vue'

const factory = (props: Record<string, unknown> = {}) =>
    mount(SlideVerify, {
        props,
        global: { stubs: { Icon: true } }
    })

const dragTo = async (wrapper: ReturnType<typeof factory>, x: number) => {
    await wrapper.find('.slide-verify__handle').trigger('mousedown', { clientX: 0 })
    window.dispatchEvent(new MouseEvent('mousemove', { clientX: x }))
    window.dispatchEvent(new MouseEvent('mouseup', { clientX: x }))
    await nextTick()
}

beforeEach(() => {
    // 固定随机数：缺口 x = 42 + 0.5 * (310 - 42 - 10 - 42) = 150
    vi.spyOn(Math, 'random').mockReturnValue(0.5)
})

afterEach(() => {
    vi.restoreAllMocks()
    vi.useRealTimers()
})

describe('slide-verify', () => {
    it('渲染缺口、拼图块与滑动条', () => {
        const wrapper = factory()
        expect(wrapper.find('.slide-verify__gap').exists()).toBe(true)
        expect(wrapper.find('.slide-verify__block').exists()).toBe(true)
        expect(wrapper.find('.slide-verify__handle').exists()).toBe(true)
        expect(wrapper.find('.slide-verify__gap').attributes('style')).toContain('left: 150px')
    })

    it('拖到目标位置判定通过并 emit success', async () => {
        const wrapper = factory()
        await dragTo(wrapper, 150)
        expect(wrapper.emitted('success')).toHaveLength(1)
        expect(wrapper.text()).toContain('验证通过')
    })

    it('容差内也通过，明显偏离则 emit fail', async () => {
        const near = factory()
        await dragTo(near, 157)
        expect(near.emitted('success')).toHaveLength(1)

        vi.useFakeTimers()
        const far = factory()
        await dragTo(far, 20)
        expect(far.emitted('fail')).toHaveLength(1)
        expect(far.emitted('success')).toBeUndefined()
        vi.runAllTimers()
    })

    it('点击刷新会重置拖动位置并 emit refresh', async () => {
        const wrapper = factory()
        await dragTo(wrapper, 80)
        const moved = wrapper.find('.slide-verify__handle').attributes('style')
        expect(moved).toContain('left: 80px')

        await wrapper.find('.slide-verify__refresh').trigger('click')
        expect(wrapper.emitted('refresh')).toHaveLength(1)
        expect(wrapper.find('.slide-verify__handle').attributes('style')).toContain('left: 0px')
    })

    it('disabled 时不响应拖动', async () => {
        const wrapper = factory({ disabled: true })
        await dragTo(wrapper, 150)
        expect(wrapper.emitted('success')).toBeUndefined()
    })
})
