import request from '@/utils/request'

// 通知记录列表
export function apiSysNoticeLogLists(params: any) {
    return request.get({ url: '/sys.noticeLog/lists', params })
}

// 通知记录详情
export function apiSysNoticeLogDetail(params: any) {
    return request.get({ url: '/sys.noticeLog/detail', params })
}
