import request from '@/utils/request'

// 菜单列表
export function apiMenuLists(params: Record<string, any>) {
    return request.get({ url: '/admin.menu/lists', params })
}
// 菜单全部
export function apiMenuAll(params?: Record<string, any>) {
    return request.get({ url: '/admin.menu/all', params })
}

// 菜单字典（类型）
export function apiMenuOptions() {
    return request.get({ url: '/admin.menu/options' })
}

// 添加菜单
export function apiMenuAdd(params: Record<string, any>) {
    return request.post({ url: '/admin.menu/add', params })
}

// 编辑菜单
export function apiMenuEdit(params: Record<string, any>) {
    return request.post({ url: '/admin.menu/edit', params })
}

// 菜单删除
export function apiMenuDelete(params: Record<string, any>) {
    return request.post({ url: '/admin.menu/delete', params })
}

//  菜单详情
export function apiMenuDetail(params: Record<string, any>) {
    return request.get({ url: '/admin.menu/detail', params })
}
