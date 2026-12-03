import 'vue-router'

declare module 'vue-router' {
    // 扩展 RouteMeta：字段与 src/router/index.ts::createRouteRecord 写入的 meta 保持一致
    interface RouteMeta {
        id?: number
        hidden?: boolean
        title?: string
        perms?: string
        query?: string
        notice?: string
        icon?: string
        type?: string
        sort?: number
        activeMenu?: string
        hideTab?: boolean
    }
}
