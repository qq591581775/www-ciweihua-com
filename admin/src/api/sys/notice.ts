import request from '@/utils/request'

// 通知配置列表
export function apiSysNoticeLists(params: any) {
    return request.get({ url: '/sys.notice/lists', params })
}

// 通知配置详情
export function apiSysNoticeDetail(params: any) {
    return request.get({ url: '/sys.notice/detail', params })
}

// 新增
export function apiSysNoticeAdd(params: any) {
    return request.post({ url: '/sys.notice/add', params })
}

// 编辑
export function apiSysNoticeEdit(params: any) {
    return request.post({ url: '/sys.notice/edit', params })
}

// 删除
export function apiSysNoticeDelete(params: any) {
    return request.post({ url: '/sys.notice/delete', params })
}

// 发送测试
export function apiSysNoticeSendTest(params: any) {
    return request.post({ url: '/sys.notice/sendTest', params })
}
