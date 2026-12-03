import request from '@/utils/request'

/** 留言板汇总 */
export function apiCmsGuestbookStat() {
    return request.get({ url: '/cms.guestbook/stat' })
}

/** 留言板列表 */
export function apiCmsGuestbookLists(params: any) {
    return request.get({ url: '/cms.guestbook/lists', params })
}

/** 留言板详情 */
export function apiCmsGuestbookDetail(params: any) {
    return request.get({ url: '/cms.guestbook/detail', params })
}

/** 回复留言 */
export function apiCmsGuestbookReply(params: any) {
    return request.post({ url: '/cms.guestbook/reply', params })
}

/** 删除留言 */
export function apiCmsGuestbookDelete(params: any) {
    return request.post({ url: '/cms.guestbook/delete', params })
}
