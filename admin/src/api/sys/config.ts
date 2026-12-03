import request from '@/utils/request'

// 字典数据
export function apiConfigDict(params: any) {
    return request.get({ url: '/sys.config/dict', params })
}

// 网站设置详情
export function apiWebSettingGet() {
    return request.get({ url: '/sys.config/website' })
}

// 网站设置保存（按卡提交本卡的键）
export function apiWebSettingSet(params: Record<string, any>) {
    return request.post({ url: '/sys.config/setWebsite', params })
}
