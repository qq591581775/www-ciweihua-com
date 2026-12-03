import request from '@/utils/request'

// 消息队列：任务列表
export function apiQueueTaskLists(params: object) {
    return request.get({ url: '/maint.queueTask/lists', params })
}

// 消息队列：任务详情
export function apiQueueTaskDetail(params: object) {
    return request.get({ url: '/maint.queueTask/detail', params })
}

// 消息队列：删除任务
export function apiQueueTaskDelete(params: object) {
    return request.post({ url: '/maint.queueTask/delete', params })
}
