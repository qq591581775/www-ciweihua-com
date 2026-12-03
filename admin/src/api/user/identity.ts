import request from '@/utils/request'

// 字典选项：{ status: [{value,label,color}], sex: [...], nation: [{value,label}] }，取值与配色档位均来自后端枚举
export function apiUserIdentityOptions() {
    return request.get({ url: '/user.identity/options' })
}

// 省市区三级联动字典（审核弹窗打开时取一次，节点取值/标签都是地名）
export function apiUserIdentityRegions() {
    return request.get({ url: '/user.identity/regions' })
}

// 实名认证列表
export function apiUserIdentityLists(params: any) {
    return request.get({ url: '/user.identity/lists', params })
}

// 实名认证详情
export function apiUserIdentityDetail(params: any) {
    return request.get({ url: '/user.identity/detail', params })
}

// 审核实名认证（状态 + 补齐栏位一次提交）
export function apiUserIdentityAudit(params: any) {
    return request.post({ url: '/user.identity/audit', params })
}

// 删除实名认证记录（id 可传单值或数组）
export function apiUserIdentityDelete(params: any) {
    return request.post({ url: '/user.identity/delete', params })
}
