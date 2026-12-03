import request from '@/utils/request'

// 字典选项：{ is_default: [{value,label,color}] }，取值与配色档位均来自后端 UserAddressIsDefaultEnum
export function apiUserAddressOptions() {
    return request.get({ url: '/user.address/options' })
}

// 地址汇总（不受列表筛选影响）
export function apiUserAddressStat() {
    return request.get({ url: '/user.address/stat' })
}

// 收货地址列表
export function apiUserAddressLists(params: any) {
    return request.get({ url: '/user.address/lists', params })
}

// 收货地址详情
export function apiUserAddressDetail(params: any) {
    return request.get({ url: '/user.address/detail', params })
}

// 删除收货地址（id 可传单值或数组）
export function apiUserAddressDelete(params: any) {
    return request.post({ url: '/user.address/delete', params })
}
