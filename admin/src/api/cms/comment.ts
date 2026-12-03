import request from '@/utils/request'

// 字典选项：{ audit_status: [{value,label,color}] }，取值与配色档位均来自后端 CmsAuditStatusEnum
export function apiCmsCommentOptions() {
    return request.get({ url: '/cms.comment/options' })
}

// 评论列表：页签计数随 lists 的 extend 下发，不单独统计接口
// 行内附带 username / article_title
export function apiCmsCommentLists(params: any) {
    return request.get({ url: '/cms.comment/lists', params })
}

// 评论详情
export function apiCmsCommentDetail(params: any) {
    return request.get({ url: '/cms.comment/detail', params })
}

// 审核评论（audit_status 与 audit_remark 一次写入；驳回必须填原因）
export function apiCmsCommentAudit(params: any) {
    return request.post({ url: '/cms.comment/audit', params })
}

// 删除评论（物理删除，id 可传单值或数组）
export function apiCmsCommentDelete(params: any) {
    return request.post({ url: '/cms.comment/delete', params })
}
