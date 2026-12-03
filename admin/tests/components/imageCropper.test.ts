import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'

const cropper = vi.hoisted(() => ({
    getCropData: vi.fn((cb: (value: string) => void) => cb('data:image/png;base64,AAAA')),
    changeScale: vi.fn(),
    rotateLeft: vi.fn(),
    rotateRight: vi.fn()
}))

vi.mock('vue-cropper', async () => {
    const { defineComponent } = await import('vue')
    return {
        VueCropper: defineComponent({
            name: 'VueCropper',
            setup() {
                return cropper
            },
            template: '<div class="cropper-stub"></div>'
        })
    }
})

import ImageCropper from '@/components/image-cropper/index.vue'

// el-dialog 会 teleport 到 body，首次渲染需等一个刷新周期后才能从 document 中查到内容
const factory = async (props: Record<string, unknown> = {}) => {
    const wrapper = mount(ImageCropper, {
        props: {
            modelValue: true,
            src: 'data:image/png;base64,AAAA',
            upload: vi.fn().mockResolvedValue({ url: '/a.png' }),
            ...props
        },
        global: { stubs: { Icon: true } },
        attachTo: document.body
    })
    await flushPromises()
    return wrapper
}

const findButton = (text: string) =>
    Array.from(document.querySelectorAll('.el-button')).find((el) =>
        el.textContent?.includes(text)
    ) as HTMLElement | undefined

afterEach(() => {
    document.body.innerHTML = ''
    vi.clearAllMocks()
})

describe('image-cropper', () => {
    it('渲染裁剪区、预览占位与工具按钮', async () => {
        await factory()
        expect(document.querySelector('.cropper-stub')).not.toBeNull()
        expect(document.querySelector('.image-cropper__preview')?.textContent).toContain('预览')
        expect(findButton('选择图片')).toBeTruthy()
        expect(findButton('放大')).toBeTruthy()
    })

    it('确定后以裁剪结果的 File 调用上传并 emit success', async () => {
        const upload = vi.fn().mockResolvedValue({ url: '/avatar.png' })
        const wrapper = await factory({ upload })
        findButton('确定并上传')?.click()
        await flushPromises()

        const file = upload.mock.calls[0][0] as File
        expect(file).toBeInstanceOf(File)
        expect(file.name).toBe('crop.png')
        expect(wrapper.emitted('success')?.[0]).toEqual([{ url: '/avatar.png' }])
        expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([false])
        expect(cropper.getCropData).toHaveBeenCalled()
    })

    it('上传失败时 emit error 且保持弹窗打开', async () => {
        const upload = vi.fn().mockRejectedValue(new Error('upload failed'))
        const wrapper = await factory({ upload })
        findButton('确定并上传')?.click()
        await flushPromises()
        expect(wrapper.emitted('error')).toHaveLength(1)
        expect(wrapper.emitted('update:modelValue')).toBeUndefined()
    })

    it('工具按钮驱动裁剪实例', async () => {
        await factory()
        findButton('放大')?.click()
        findButton('左转')?.click()
        expect(cropper.changeScale).toHaveBeenCalledWith(1)
        expect(cropper.rotateLeft).toHaveBeenCalled()
    })
})
