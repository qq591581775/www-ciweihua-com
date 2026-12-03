import request from '@/utils/request'

/* ==================== 广告 ==================== */

/** 广告统计 */
export function apiCmsAdStat() {
    return request.get({ url: '/cms.ad/stat' })
}

/** 广告列表 */
export function apiCmsAdLists(params: any) {
    return request.get({ url: '/cms.ad/lists', params })
}

/** 广告详情 */
export function apiCmsAdDetail(params: any) {
    return request.get({ url: '/cms.ad/detail', params })
}

/** 新增广告 */
export function apiCmsAdAdd(params: any) {
    return request.post({ url: '/cms.ad/add', params })
}

/** 编辑广告 */
export function apiCmsAdEdit(params: any) {
    return request.post({ url: '/cms.ad/edit', params })
}

/** 删除广告 */
export function apiCmsAdDelete(params: any) {
    return request.post({ url: '/cms.ad/delete', params })
}

/** 单字段更新（排序、状态） */
export function apiCmsAdUpdate(params: any) {
    return request.post({ url: '/cms.ad/update', params })
}
