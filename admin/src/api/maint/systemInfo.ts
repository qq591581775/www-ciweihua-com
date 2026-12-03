import request from '@/utils/request'

// 维护：系统信息
export function apiMaintSystemInfo() {
    return request.get({ url: '/maint.system/info' })
}
