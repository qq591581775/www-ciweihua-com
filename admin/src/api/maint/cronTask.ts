import request from '@/utils/request'

// 计划任务：统计
export function apiCronTaskStat() {
    return request.get({ url: '/maint.cronTask/stat' })
}

// 计划任务：列表
export function apiCronTaskLists(params: object) {
    return request.get({ url: '/maint.cronTask/lists', params })
}

// 计划任务：详情
export function apiCronTaskDetail(params: object) {
    return request.get({ url: '/maint.cronTask/detail', params })
}

// 计划任务：新增
export function apiCronTaskAdd(params: object) {
    return request.post({ url: '/maint.cronTask/add', params })
}

// 计划任务：编辑
export function apiCronTaskEdit(params: object) {
    return request.post({ url: '/maint.cronTask/edit', params })
}

// 计划任务：删除
export function apiCronTaskDelete(params: object) {
    return request.post({ url: '/maint.cronTask/delete', params })
}

// 计划任务：启用 / 停用
export function apiCronTaskUpdate(params: object) {
    return request.post({ url: '/maint.cronTask/update', params })
}

// 计划任务：立即执行
export function apiCronTaskRunNow(params: object) {
    return request.post({ url: '/maint.cronTask/runNow', params })
}

// 计划任务：执行日志
export function apiCronTaskLogs(params: object) {
    return request.get({ url: '/maint.cronTask/logs', params })
}

// 计划任务：处理器选项
export function apiCronTaskOptions() {
    return request.get({ url: '/maint.cronTask/options' })
}
