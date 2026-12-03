import request from '@/utils/request'

/** 操作日志列表 */
export function apiLogLists(params: any) {
    return request.get({ url: '/admin.log/lists', params })
}

/** 操作日志详情 */
export function apiLogDetail(params: any) {
    return request.get({ url: '/admin.log/detail', params })
}

/** 删除操作日志（id 可传单值或数组） */
export function apiLogDelete(params: any) {
    return request.post({ url: '/admin.log/delete', params })
}

/** 清空操作日志 */
export function apiLogClear() {
    return request.post({ url: '/admin.log/clear' })
}
