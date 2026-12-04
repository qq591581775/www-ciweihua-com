import request from '@/utils/request'

// 消息队列：任务列表
export function apiQueueTaskLists(params: object) {
    return request.get({ url: '/maint.queue/lists', params })
}

// 消息队列：任务详情
export function apiQueueTaskDetail(params: object) {
    return request.get({ url: '/maint.queue/detail', params })
}

// 消息队列：删除任务
export function apiQueueTaskDelete(params: object) {
    return request.post({ url: '/maint.queue/delete', params })
}
