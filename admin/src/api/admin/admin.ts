import request from '@/utils/request'

/** 用户信息 */
export function apiAdminMySelf() {
    return request.get({ url: '/admin.admin/mySelf' })
}

/** 编辑管理员信息 */
export function apiAdminEditSelf(params: any) {
    return request.post({ url: '/admin.admin/editSelf', params })
}

// 管理员字典选项（状态，含配色档位）
export function apiAdminOptions() {
    return request.get({ url: '/admin.admin/options' })
}

// 管理员列表
export function apiAdminLists(params: any) {
    return request.get({ url: '/admin.admin/index', params })
}

// 管理员添加
export function apiAdminAdd(params: any) {
    return request.post({ url: '/admin.admin/add', params })
}

// 管理员编辑
export function apiAdminEdit(params: any) {
    return request.post({ url: '/admin.admin/edit', params })
}

// 管理员删除
export function apiAdminDelete(params: any) {
    return request.post({ url: '/admin.admin/delete', params })
}


// 管理员详情
export function apiAdminDetail(params: any) {
    return request.get({ url: '/admin.admin/detail', params })
}
