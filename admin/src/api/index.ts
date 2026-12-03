import config from '@/config'
import request from '@/utils/request'

// 站点配置（供应用启动时读取）
export function apiConfigGet() {
    return request.get({ url: '/index/config' })
}

// 工作台主页
export function apiIndex() {
    return request.get({ url: '/index/index' })
}

// 清除系统缓存
export function apiIndexClear() {
    return request.post({ url: '/index/clear' })
}

/** 登录 */
export function apiIndexAccount(params: Record<string, any>) {
    return request.post({ url: '/index/account', params: { ...params, terminal: config.terminal } })
}

/** 退出登录 */
export function apiIndexLogout() {
    return request.post({ url: '/index/logout' })
}
