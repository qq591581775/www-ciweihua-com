import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import PageHeader from '@/components/page-header/index.vue'

const router = vi.hoisted(() => ({ back: vi.fn(), push: vi.fn() }))
vi.mock('vue-router', () => ({ useRouter: () => router }))

const factory = (props: Record<string, unknown> = {}, slots: Record<string, string> = {}) =>
    mount(PageHeader, {
        props: { title: '插件安装', ...props },
        slots,
        global: { stubs: { Icon: true } }
    })

beforeEach(() => {
    vi.clearAllMocks()
})

describe('page-header', () => {
    it('渲染标题、描述与右侧插槽', () => {
        const wrapper = factory({ description: '请确认检查结果' }, { default: '<span class="extra">自定义</span>' })
        expect(wrapper.text()).toContain('插件安装')
        expect(wrapper.text()).toContain('请确认检查结果')
        expect(wrapper.find('.extra').exists()).toBe(true)
    })

    it('cancelText 非空时渲染取消按钮，点击后 emit 并返回上一页', async () => {
        const wrapper = factory({ cancelText: '取消' })
        const button = wrapper.find('.el-button')
        expect(button.exists()).toBe(true)
        expect(button.text()).toBe('取消')

        await button.trigger('click')
        expect(wrapper.emitted('cancel')).toHaveLength(1)
        expect(router.back).toHaveBeenCalledTimes(1)
    })

    it('父页面监听 @cancel 时不再自动返回', async () => {
        const onCancel = vi.fn()
        const wrapper = factory({ cancelText: '取消', onCancel })
        await wrapper.find('.el-button').trigger('click')
        expect(onCancel).toHaveBeenCalledTimes(1)
        expect(router.back).not.toHaveBeenCalled()
    })

    it('back=true 渲染返回链接并回退', async () => {
        const wrapper = factory({ back: true })
        await wrapper.find('.page-header__back').trigger('click')
        expect(wrapper.emitted('back')).toHaveLength(1)
        expect(router.back).toHaveBeenCalledTimes(1)
    })

    it('back 为路径时跳转指定地址', async () => {
        const wrapper = factory({ back: '/admin/sys/addons' })
        await wrapper.find('.page-header__back').trigger('click')
        expect(router.push).toHaveBeenCalledWith('/admin/sys/addons')
        expect(router.back).not.toHaveBeenCalled()
    })

    it('父页面监听 @back 时不再自动回退', async () => {
        const onBack = vi.fn()
        const wrapper = factory({ back: true, onBack })
        await wrapper.find('.page-header__back').trigger('click')
        expect(onBack).toHaveBeenCalledTimes(1)
        expect(router.back).not.toHaveBeenCalled()
    })
})
