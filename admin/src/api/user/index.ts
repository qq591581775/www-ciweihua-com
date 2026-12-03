import request from '@/utils/request'

// 字典选项：{ terminal: [{value,label,color}] }
// terminal 为注册终端的取值与配色档位（后端 TerminalEnum）
export function apiUserIndexOptions() {
    return request.get({ url: '/user.index/options' })
}

// 用户列表
export function apiUserIndexLists(params: any) {
    return request.get({ url: '/user.index/lists', params })
}

// 用户详情
export function apiUserIndexDetail(params: any) {
    return request.get({ url: '/user.index/detail', params })
}

// 更新用户字段（分组）：id 可传数组，批量改分组走这一个端点
export function apiUserIndexUpdate(params: any) {
    return request.post({ url: '/user.index/update', params })
}
