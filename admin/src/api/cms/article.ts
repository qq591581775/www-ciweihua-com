import request from '@/utils/request'

// 字典选项：{ status: [{value,label,color}], yes_no: [{value,label,color}] }
// status 含已发布/草稿/定时发布/已隐藏，yes_no 供置顶、推荐、允许评论三个开关共用
export function apiCmsArticleOptions() {
    return request.get({ url: '/cms.article/options' })
}

// 文章汇总（不受列表筛选影响）
export function apiCmsArticleStat() {
    return request.get({ url: '/cms.article/stat' })
}

// 文章列表：栏目筛选含子栏目，浏览量按「虚拟 + 实际」合计下发
export function apiCmsArticleLists(params: any) {
    return request.get({ url: '/cms.article/lists', params })
}

// 文章详情（含正文）
export function apiCmsArticleDetail(params: any) {
    return request.get({ url: '/cms.article/detail', params })
}

// 新增文章
export function apiCmsArticleAdd(params: any) {
    return request.post({ url: '/cms.article/add', params })
}

// 编辑文章
export function apiCmsArticleEdit(params: any) {
    return request.post({ url: '/cms.article/edit', params })
}

// 删除文章（物理删除，id 可传单值或数组；不级联删评论）
export function apiCmsArticleDelete(params: any) {
    return request.post({ url: '/cms.article/delete', params })
}

// 单字段更新（标题、排序、状态、置顶、推荐、允许评论、虚拟浏览量）
// 状态传 publish_now=1 表示立即发布并把发布时间改为当前时间
export function apiCmsArticleUpdate(params: any) {
    return request.post({ url: '/cms.article/update', params })
}
