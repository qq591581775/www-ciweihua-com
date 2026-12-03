import request from '@/utils/request'

// 字典选项：{ status: [{value,label,color}] }，取值与配色档位均来自后端 StatusEnum
export function apiUserGroupOptions() {
    return request.get({ url: '/user.group/options' })
}

// 分组汇总（不受列表筛选影响）
export function apiUserGroupStat() {
    return request.get({ url: '/user.group/stat' })
}

// 分组列表
export function apiUserGroupLists(params: any) {
    return request.get({ url: '/user.group/lists', params })
}

// 分组详情
export function apiUserGroupDetail(params: any) {
    return request.get({ url: '/user.group/detail', params })
}

// 全部分组（用户列表的分组筛选与行内下拉用，含停用项）
export function apiUserGroupAll() {
    return request.get({ url: '/user.group/all' })
}

// 新增分组
export function apiUserGroupAdd(params: any) {
    return request.post({ url: '/user.group/add', params })
}

// 编辑分组
export function apiUserGroupEdit(params: any) {
    return request.post({ url: '/user.group/edit', params })
}

// 删除分组（id 可传单值或数组）
export function apiUserGroupDelete(params: any) {
    return request.post({ url: '/user.group/delete', params })
}

// 更新分组字段（名称、排序、状态、备注）
export function apiUserGroupUpdate(params: any) {
    return request.post({ url: '/user.group/update', params })
}
