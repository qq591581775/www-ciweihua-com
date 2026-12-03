import request from '@/utils/request'

/** 友情链接汇总 */
export function apiCmsLinkStat() {
    return request.get({ url: '/cms.link/stat' })
}

/** 友情链接列表 */
export function apiCmsLinkLists(params: any) {
    return request.get({ url: '/cms.link/lists', params })
}

/** 友情链接详情 */
export function apiCmsLinkDetail(params: any) {
    return request.get({ url: '/cms.link/detail', params })
}

/** 新增友情链接 */
export function apiCmsLinkAdd(params: any) {
    return request.post({ url: '/cms.link/add', params })
}

/** 编辑友情链接 */
export function apiCmsLinkEdit(params: any) {
    return request.post({ url: '/cms.link/edit', params })
}

/** 删除友情链接 */
export function apiCmsLinkDelete(params: any) {
    return request.post({ url: '/cms.link/delete', params })
}

/** 单字段更新（名称、排序、状态） */
export function apiCmsLinkUpdate(params: any) {
    return request.post({ url: '/cms.link/update', params })
}
