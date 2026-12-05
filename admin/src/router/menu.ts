import { RouterView, type RouteRecordRaw } from 'vue-router'

import { MenuEnum } from '@/enums/appEnums'
import { getNormalPath } from '@/utils/util'

// views 下参与菜单路由的三种文件位置：
// 单页面 views/cms/article.vue、域目录页 views/admin/admin/index.vue、
// 以及同一域内的兄弟页面（views/sys/config/index.vue 之外的平级 .vue 已由第二条覆盖）。
const modules = import.meta.glob([
    '/src/views/*.vue',
    '/src/views/*/*.vue',
    '/src/views/*/*/*.vue'
])

/**
 * 后端菜单数据（admin_menu 行）转换为前端路由前的形状。
 *
 * url 是页面路径，与 views 目录一一对应：`admin/admin/index` 就是
 * `views/admin/admin/index.vue`，`cms/article` 就是 `views/cms/article.vue`；
 * perms 是接口权限（如 `admin.admin/index`），只用于鉴权与按钮显隐。
 */
export interface AdminMenuRoute {
    id: number
    pid: number
    name: string
    url: string
    perms: string
    icon: string
    type: string
    sort: string | number
    is_show: number
    children?: AdminMenuRoute[]
}

// 终端前缀（本终端是 admin）：history 的 base 已经是 /admin/，
// 菜单 url 存的是完整地址（/admin/admin/index），路由 path 不能再带这一段，
// 否则浏览器会拼成 /admin/admin/admin/index。
function terminalSegment() {
    // 生产构建 base 是 /admin/；单测环境 base 为 /，回落到后台的终端名
    const fromBase = String(import.meta.env.BASE_URL || '').replace(/^\/+|\/+$/g, '')
    return fromBase || 'admin'
}

// 页面路由路径：去掉终端前缀那一段，其余与菜单 url 一致
function routePathOf(pageUrl: string) {
    const url = String(pageUrl || '').replace(/^\/+/, '')
    const terminal = terminalSegment()
    if (url.startsWith(`${terminal}/`)) {
        return url.slice(terminal.length + 1)
    }
    return url
}

// 视图候选：页面文件优先，其次同名目录下的 index.vue
function viewCandidates(pagePath: string) {
    return [pagePath, `${pagePath}/index`]
}

function resolveRouteView(candidates: string[]) {
    for (const candidate of candidates) {
        const view = loadRouteView(candidate)
        if (view) {
            return view
        }
    }
    return null
}

function baseMeta(route: AdminMenuRoute) {
    return {
        id: route.id,
        hidden: !route.is_show,
        title: route.name,
        perms: route.perms,
        query: '',
        icon: route.icon,
        type: route.type,
        sort: Number(route.sort) || 0
    }
}

export function filterAsyncRoutes(
    routes: AdminMenuRoute[],
    firstRoute = true
): RouteRecordRaw[] {
    const records: RouteRecordRaw[] = []
    routes.forEach((route) => {
        const routeRecord = createRouteRecord(route, firstRoute)
        // 菜单里指向不存在的视图时直接丢掉这一条，而不是整棵路由构建失败。
        // 历史菜单数据里混进过已下线模块的页面，一旦抛错会让权限守卫把状态清掉。
        if (!routeRecord) {
            return
        }
        if (route.children && route.children.length) {
            const children = filterAsyncRoutes(route.children, false)
            if (!children.length && route.type === MenuEnum.CATALOGUE) {
                return
            }
            routeRecord.children = children
        }
        records.push(routeRecord)
    })

    // 菜单顺序已由后端按 id 返回，sort 全 0 时不再重排
    return records
}

// 创建一条路由记录
export function createRouteRecord(
    route: AdminMenuRoute,
    firstRoute: boolean
): RouteRecordRaw | null {
    // 目录和页面都在 url 里给了路径段：目录是单个段（cms、sys），页面是完整路径
    // （cms/article、admin/admin/index）。页面用绝对路径，避免父目录再拼一段。
    const segment = route.url || `menu-${route.id}`

    if (route.type === MenuEnum.CATALOGUE) {
        const catalogPath = firstRoute ? `/${segment}` : segment
        const catalogRecord: Partial<RouteRecordRaw> = {
            path: catalogPath,
            name: Symbol(catalogPath),
            // 布局统一由 INDEX_ROUTE 提供（见 permission.ts），目录只做一层 RouterView，
            // 避免 firstRoute 目录自套 Layout 后与根布局叠成两层。
            component: RouterView,
            meta: baseMeta(route)
        }
        // 没有子项的目录（如「移动端」）本身就是一个页面：把它当作容器，
        // 页面挂到 `<目录>/index` 上并让目录路径重定向过去，这样既有侧边栏也不会空白。
        if (!route.children || !route.children.length) {
            const view = resolveRouteView(viewCandidates(`${segment}/index`))
            // 空目录又找不到同名页面时，这个菜单点进去只会白屏（如残留的
            // 「公众号」「小程序」「APP」），按无效菜单丢弃，和下面的页面分支保持一致。
            if (!view) {
                console.warn(`[menu] 目录「${route.name}」没有子项也没有页面 ${segment}/index，已跳过`)
                return null
            }
            const pagePath = `/${routePathOf(`${segment}/index`)}`
            catalogRecord.redirect = pagePath
            catalogRecord.children = [
                {
                    path: pagePath,
                    name: Symbol(pagePath),
                    component: view,
                    meta: { ...baseMeta(route), title: route.name, type: MenuEnum.MENU }
                } as RouteRecordRaw
            ]
        }
        return catalogRecord as RouteRecordRaw
    }

    if (route.type !== MenuEnum.MENU) {
        return null
    }

    const view = resolveRouteView(viewCandidates(segment))
    if (!view) {
        console.warn(`[menu] 菜单「${route.name}」的页面路径 ${route.url} 未找到对应视图，已跳过`)
        return null
    }

    // 视图按完整路径找（views/admin/admin/index.vue），路由路径去掉终端前缀
    const pagePath = `/${routePathOf(segment)}`
    return {
        // 一级菜单就是页面（如「主页」）时不再自套布局：布局统一由根记录 INDEX_ROUTE 提供，
        // 本记录作为它的子路由挂载（见 permission.ts），否则父路由与空路径子路由同 path，
        // matcher 会选中没有内容的父记录，进入 /admin/index 就是一片空白。
        path: pagePath,
        name: Symbol(pagePath),
        component: view,
        meta: baseMeta(route)
    } as RouteRecordRaw
}

// 动态加载组件。pagePath 是 views 下的相对路径（不含 .vue）：
// 单页面写 cms/article，目录页写 admin/admin/index。
export function loadRouteView(pagePath: string) {
    const exactKey = `/src/views/${pagePath}.vue`

    // 只认精确路径。历史实现用 endsWith 做后缀回退，主页候选 index/index 会被
    // user/index/index.vue 命中，导致 /admin/index 渲染成用户列表；找不到时返回 null，
    // 由调用方继续尝试下一个候选（如单页面 index）。
    return modules[exactKey] ?? null
}

// 找到第一个有效的路由
export function findFirstValidRoute(routes: RouteRecordRaw[]): string | undefined {
    for (const route of routes) {
        if (route.meta?.type == MenuEnum.MENU && !route.meta?.hidden && !isExternalRoute(route.path)) {
            return route.name as string
        }
        if (route.children) {
            const name = findFirstValidRoute(route.children)
            if (name) {
                return name
            }
        }
    }
}

function isExternalRoute(path: unknown) {
    return typeof path === 'string' && /^https?:\/\//.test(path)
}

/**
 * 侧边栏菜单项地址：父级路径 + 子路由 path。
 *
 * 子路由若已是绝对路径（以 / 开头，如 /cms/article），必须直接用；
 * 再拼父级目录会得到 cms/cms/article，点击后落到不存在的地址。
 */
export function resolveMenuPath(parentPath: string, path: string): string {
    if (/^https?:\/\//.test(path)) {
        return path
    }
    if (path.startsWith('/')) {
        return getNormalPath(path)
    }

    return getNormalPath(`${parentPath}/${path}`)
}
