import request from '@/utils/request'

// 用户配置：注册、登录与默认头像
export function apiUserConfigGet() {
    return request.get({ url: '/user.config/user' })
}

// 保存用户配置（只提交本页出现的键）
export function apiUserConfigSet(params: Record<string, any>) {
    return request.post({ url: '/user.config/setUser', params })
}
