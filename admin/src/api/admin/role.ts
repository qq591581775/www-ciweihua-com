import request from '@/utils/request'

// 角色统计
export function apiRoleStat() {
    return request.get({ url: '/admin.role/stat' })
}

// 角色列表
export function apiRoleLists(params: any) {
    return request.get({ url: '/admin.role/lists', params })
}

// 角色列表全部
export function apiRoleAll(params?: any) {
    return request.get({ url: '/admin.role/all', params })
}

// 添加角色
export function apiRoleAdd(params: any) {
    return request.post({ url: '/admin.role/add', params })
}

// 编辑角色
export function apiRoleEdit(params: any) {
    return request.post({ url: '/admin.role/edit', params })
}

// 删除角色
export function apiRoleDelete(params: any) {
    return request.post({ url: '/admin.role/delete', params })
}

