import request from '@/utils/request'

// 用户统计看板数据
export function apiUserStatIndex(params?: any) {
    return request.get({ url: '/user.stat/index', params })
}
