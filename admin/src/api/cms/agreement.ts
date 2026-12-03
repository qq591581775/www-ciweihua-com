import request from '@/utils/request'

// SEO 快照汇总
export function apiCmsSeoStat() {
    return request.get({ url: '/cms.seo/stat' })
}

// 重建全部静态 SEO 快照
export function apiCmsSeoRebuild() {
    return request.post({ url: '/cms.seo/rebuild' })
}
