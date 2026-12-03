import request from '@/utils/request'

/** 标签汇总 */
export function apiCmsTagStat() {
    return request.get({ url: '/cms.tag/stat' })
}

/** 标签列表 */
export function apiCmsTagLists(params: any) {
    return request.get({ url: '/cms.tag/lists', params })
}

/** 全部标签（下拉） */
export function apiCmsTagAll() {
    return request.get({ url: '/cms.tag/all' })
}

/** 标签详情 */
export function apiCmsTagDetail(params: any) {
    return request.get({ url: '/cms.tag/detail', params })
}

/** 新增标签 */
export function apiCmsTagAdd(params: any) {
    return request.post({ url: '/cms.tag/add', params })
}

/** 编辑标签 */
export function apiCmsTagEdit(params: any) {
    return request.post({ url: '/cms.tag/edit', params })
}

/** 删除标签 */
export function apiCmsTagDelete(params: any) {
    return request.post({ url: '/cms.tag/delete', params })
}

/** 单字段更新（名称、排序、状态） */
export function apiCmsTagUpdate(params: any) {
    return request.post({ url: '/cms.tag/update', params })
}
