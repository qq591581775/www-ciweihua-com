import request from '@/utils/request'

// 字典选项：{ type: [{value,label,color}], terminal: [{value,label,color}] }，取值与配色档位均来自后端枚举
export function apiUserLogOptions() {
    return request.get({ url: '/user.log/options' })
}

// 用户日志列表
export function apiUserLogLists(params: any) {
    return request.get({ url: '/user.log/lists', params })
}

// 用户日志详情
export function apiUserLogDetail(params: any) {
    return request.get({ url: '/user.log/detail', params })
}

// 删除用户日志（id 可传单值或数组）
export function apiUserLogDelete(params: any) {
    return request.post({ url: '/user.log/delete', params })
}

// 清空用户日志
export function apiUserLogClear() {
    return request.post({ url: '/user.log/clear' })
}
