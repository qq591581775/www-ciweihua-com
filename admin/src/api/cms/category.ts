import request from '@/utils/request'

// 字典选项：{ type: [{value,label,color}], status: [...] }
// type 是栏目类型（普通/单页/外部链接），status 是显示与隐藏，取值与配色档位都来自后端枚举
export function apiCmsCategoryOptions() {
    return request.get({ url: '/cms.category/options' })
}

// 栏目汇总（不受列表筛选影响）
export function apiCmsCategoryStat() {
    return request.get({ url: '/cms.category/stat' })
}

// 栏目列表：无筛选时整表转树，带筛选时命中行连同上级一起返回
export function apiCmsCategoryLists(params: any) {
    return request.get({ url: '/cms.category/lists', params })
}

// 栏目详情
export function apiCmsCategoryDetail(params: any) {
    return request.get({ url: '/cms.category/detail', params })
}

// 栏目树：文章表单与栏目筛选用，隐藏栏目也返回（前端置灰，选不了但看得见）
export function apiCmsCategoryTree() {
    return request.get({ url: '/cms.category/tree' })
}

// 新增栏目
export function apiCmsCategoryAdd(params: any) {
    return request.post({ url: '/cms.category/add', params })
}

// 编辑栏目
export function apiCmsCategoryEdit(params: any) {
    return request.post({ url: '/cms.category/edit', params })
}

// 删除栏目（物理删除）：栏下有文章或有子栏目时后端会拒绝
export function apiCmsCategoryDelete(params: any) {
    return request.post({ url: '/cms.category/delete', params })
}

// 单字段更新（名称、排序、状态、备注）：id 可传数组
export function apiCmsCategoryUpdate(params: any) {
    return request.post({ url: '/cms.category/update', params })
}
