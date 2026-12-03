import request from '@/utils/request'

export function apiFileAddCate(params: Record<string, any>) {
    return request.post({ url: '/sys.file/addCate', params })
}

export function apiFileEditCate(params: Record<string, any>) {
    return request.post({ url: '/sys.file/editCate', params })
}

// 文件分类删除
export function apiFileDelCate(params: Record<string, any>) {
    return request.post({ url: '/sys.file/delCate', params })
}

// 文件分类列表
export function apiFileAllCate(params: Record<string, any>) {
    return request.get({ url: '/sys.file/listCate', params })
}

// 文件列表
export function apiFileLists(params: Record<string, any>) {
    return request.get(
        { url: '/sys.file/lists', params },
        { isOpenRetry: false }
    )
}

// 文件删除
export function apiFileDelete(params: Record<string, any>) {
    return request.post({ url: '/sys.file/delete', params })
}

// 文件移动
export function apiFileMove(params: Record<string, any>) {
    return request.post({ url: '/sys.file/move', params })
}

// 文件重命名
export function apiFileRename(params: { id: number; name: string }) {
    return request.post({ url: '/sys.file/rename', params })
}
