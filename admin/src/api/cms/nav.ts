import request from '@/utils/request'

/** 导航汇总 */
export function apiCmsNavStat() {
    return request.get({ url: '/cms.nav/stat' })
}

/** 导航列表 */
export function apiCmsNavLists(params: any) {
    return request.get({ url: '/cms.nav/lists', params })
}

/** 导航详情 */
export function apiCmsNavDetail(params: any) {
    return request.get({ url: '/cms.nav/detail', params })
}

/** 新增导航 */
export function apiCmsNavAdd(params: any) {
    return request.post({ url: '/cms.nav/add', params })
}

/** 编辑导航 */
export function apiCmsNavEdit(params: any) {
    return request.post({ url: '/cms.nav/edit', params })
}

/** 删除导航 */
export function apiCmsNavDelete(params: any) {
    return request.post({ url: '/cms.nav/delete', params })
}

/** 单字段更新（名称、链接、排序、状态） */
export function apiCmsNavUpdate(params: any) {
    return request.post({ url: '/cms.nav/update', params })
}
