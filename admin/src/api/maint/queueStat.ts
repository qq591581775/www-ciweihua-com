import request from '@/utils/request'

// 消息队列：队列统计
export function apiQueueStat(params?: object) {
    return request.get({ url: '/maint.queueStat/stat', params })
}

// 消息队列：投递任务
export function apiQueuePush(params: object) {
    return request.post({ url: '/maint.queueStat/push', params })
}

// 消息队列：命名任务选项
export function apiQueueOptions() {
    return request.get({ url: '/maint.queueStat/options' })
}
