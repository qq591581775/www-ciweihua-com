import request from '@/utils/request'

/* ==================== 广告位 ==================== */

/** 广告位汇总 */
export function apiCmsAdPositionStat() {
    return request.get({ url: '/cms.adPosition/stat' })
}

/** 广告位列表 */
export function apiCmsAdPositionLists(params: any) {
    return request.get({ url: '/cms.adPosition/lists', params })
}

/** 全部广告位（下拉） */
export function apiCmsAdPositionAll() {
    return request.get({ url: '/cms.adPosition/all' })
}

/** 广告位详情 */
export function apiCmsAdPositionDetail(params: any) {
    return request.get({ url: '/cms.adPosition/detail', params })
}

/** 新增广告位 */
export function apiCmsAdPositionAdd(params: any) {
    return request.post({ url: '/cms.adPosition/add', params })
}

/** 编辑广告位 */
export function apiCmsAdPositionEdit(params: any) {
    return request.post({ url: '/cms.adPosition/edit', params })
}

/** 删除广告位 */
export function apiCmsAdPositionDelete(params: any) {
    return request.post({ url: '/cms.adPosition/delete', params })
}
