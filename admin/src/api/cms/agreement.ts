import request from '@/utils/request'

// 协议版本汇总（按协议过滤）
export function apiCmsAgreementVersionStat(params?: any) {
    return request.get({ url: '/cms.agreementVersion/stat', params })
}

// 协议版本列表
export function apiCmsAgreementVersionLists(params: any) {
    return request.get({ url: '/cms.agreementVersion/lists', params })
}

// 协议版本详情（含正文）
export function apiCmsAgreementVersionDetail(params: any) {
    return request.get({ url: '/cms.agreementVersion/detail', params })
}

// 协议同意记录汇总
export function apiCmsAgreementConsentStat(params?: any) {
    return request.get({ url: '/cms.agreementConsent/stat', params })
}

// 协议同意记录列表
export function apiCmsAgreementConsentLists(params: any) {
    return request.get({ url: '/cms.agreementConsent/lists', params })
}

// SEO 快照汇总
export function apiCmsSeoStat() {
    return request.get({ url: '/cms.seo/stat' })
}

// 重建全部静态 SEO 快照
export function apiCmsSeoRebuild() {
    return request.post({ url: '/cms.seo/rebuild' })
}
