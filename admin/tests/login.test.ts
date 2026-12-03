import { describe, it, expect, vi } from 'vitest'

// 登录接口只关心请求参数，不需要真实 axios 实例
vi.mock('@/utils/request', () => ({
    default: {
        post: vi.fn((options: any) => options),
        get: vi.fn(),
    },
}))

import request from '@/utils/request'
import { apiIndexAccount } from '@/api/index'
import config from '@/config/index'

describe('admin 端登录', () => {
    it('调用统一登录入口并带上终端标识', () => {
        const options: any = apiIndexAccount({ account: 'admin', password: 'admin123' })

        expect(options.url).toBe('/index/account')
        expect(options.params.account).toBe('admin')
        expect(options.params.password).toBe('admin123')
        expect(options.params.terminal).toBe(config.terminal)
        expect(request.post).toHaveBeenCalledTimes(1)
    })

    it('终端标识与后端 TerminalEnum 对齐', () => {
        expect(config.terminal).toBe('admin')
    })
})
