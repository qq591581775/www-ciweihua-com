import request from '@/utils/request'

// 行政区列表
export function apiSysCityLists(params: any) {
    return request.get({ url: '/sys.city/lists', params })
}

// 行政区树
export function apiSysCityTree() {
    return request.get({ url: '/sys.city/tree' })
}

// 行政区详情
export function apiSysCityDetail(params: any) {
    return request.get({ url: '/sys.city/detail', params })
}

// 新增
export function apiSysCityAdd(params: any) {
    return request.post({ url: '/sys.city/add', params })
}

// 编辑
export function apiSysCityEdit(params: any) {
    return request.post({ url: '/sys.city/edit', params })
}

// 删除
export function apiSysCityDelete(params: any) {
    return request.post({ url: '/sys.city/delete', params })
}
