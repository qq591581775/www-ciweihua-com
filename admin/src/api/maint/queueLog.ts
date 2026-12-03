import request from '@/utils/request'

// 消息队列：执行日志列表
export function apiQueueLogLists(params: object) {
    return request.get({ url: '/maint.queueLog/lists', params })
}
