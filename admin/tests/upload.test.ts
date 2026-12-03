import { beforeEach, describe, expect, it, vi } from 'vitest'

const post = vi.hoisted(() => vi.fn())
vi.mock('@/utils/request', () => ({
    default: { post, get: vi.fn(), getAxiosInstance: vi.fn() }
}))

import { dataUrlToFile, extractUploadUrl, uploadImage } from '@/utils/upload'

const PNG_DATA_URL =
    'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4//8/AwAI/AL+X6X9GQAAAABJRU5ErkJggg=='

describe('dataUrlToFile', () => {
    it('把 base64 图片还原成带正确后缀与 MIME 的 File', () => {
        const file = dataUrlToFile(PNG_DATA_URL, 'avatar')
        expect(file).toBeInstanceOf(File)
        expect(file.name).toBe('avatar.png')
        expect(file.type).toBe('image/png')
        expect(file.size).toBeGreaterThan(0)
    })

    it('缺少 dataURL 前缀时安全降级为 png', () => {
        const file = dataUrlToFile('AAAA', 'crop')
        expect(file.name).toBe('crop.png')
        expect(file.type).toBe('image/png')
    })
})

describe('extractUploadUrl', () => {
    it('兼容字符串与多种嵌套结构', () => {
        expect(extractUploadUrl('/uploads/a.png')).toBe('/uploads/a.png')
        expect(extractUploadUrl({ url: 'https://x/a.png' })).toBe('https://x/a.png')
        expect(extractUploadUrl({ uri: '/a.png' })).toBe('/a.png')
        expect(extractUploadUrl({ path: '/b.png' })).toBe('/b.png')
        expect(extractUploadUrl({ file: { url: '/c.png' } })).toBe('/c.png')
        expect(extractUploadUrl({ data: { url: '/d.png' } })).toBe('/d.png')
    })

    it('无有效地址时返回空串', () => {
        expect(extractUploadUrl(null)).toBe('')
        expect(extractUploadUrl({})).toBe('')
        expect(extractUploadUrl({ url: '' })).toBe('')
    })
})

describe('uploadImage', () => {
    beforeEach(() => {
        vi.clearAllMocks()
        post.mockResolvedValue({ url: '/a.png' })
    })

    it('用 FormData 与 multipart 头调用统一文件接口', async () => {
        const file = new File(['x'], 'a.png', { type: 'image/png' })
        await uploadImage(file)

        expect(post).toHaveBeenCalledTimes(1)
        const config = post.mock.calls[0][0]
        expect(config.url).toBe('/file/image')
        expect(config.data).toBeInstanceOf(FormData)
        expect(config.data.get('file')).toBe(file)
        expect(config.headers['Content-Type']).toContain('multipart/form-data')
    })
})
