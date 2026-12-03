import request from '@/utils/request'

// 管理员令牌字典选项（终端/状态，含配色档位）
export function apiTokenOptions() {
    return request.get({ url: '/admin.token/options' })
}

// 管理员令牌列表
export function apiTokenLists(params: any) {
    return request.get({ url: '/admin.token/lists', params })
}

// 管理员令牌详情
export function apiTokenDetail(params: any) {
    return request.get({ url: '/admin.token/detail', params })
}

// 删除管理员令牌
export function apiTokenDelete(params: any) {
    return request.post({ url: '/admin.token/delete', params })
}
