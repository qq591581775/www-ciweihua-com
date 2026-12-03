import request from '@/utils/request'

// 字典选项：{ terminal: [{value,label,color}], status: [{value,label,color}] }，取值与配色档位均来自后端枚举
export function apiUserTokenOptions() {
    return request.get({ url: '/user.token/options' })
}

// 登录设备列表
export function apiUserTokenLists(params: any) {
    return request.get({ url: '/user.token/lists', params })
}

// 登录设备详情
export function apiUserTokenDetail(params: any) {
    return request.get({ url: '/user.token/detail', params })
}

// 强制下线（删除登录令牌）
export function apiUserTokenDelete(params: any) {
    return request.post({ url: '/user.token/delete', params })
}
