import { RouterView, type RouteRecordRaw } from 'vue-router'

import { MenuEnum } from '@/enums/appEnums'

import { LAYOUT } from './routes'

// 匹配 views 根目录下的单页面、有子页面的业务域目录（admin / log / menu / role / token），
// 以及三层业务域页面（user/index、order/index 等域/控制器结构）。
// 再深的层级是共用组件，不参与菜单路由。
const modules = import.meta.glob([
    '/src/views/*.vue',
    '/src/views/*/*.vue',
    '/src/views/*/*/*.vue'
])

// 一级目录的路由路径与视图目录。菜单表不再存 paths/component，
// 目录本身用菜单名称对应，子菜单按 url 的控制器名自动推导。
const CATALOG_META: Record<string, { path: string; view: string }> = {
    管理: { path: 'admin', view: 'admin' },
    用户: { path: 'user', view: 'user' },
    内容: { path: 'cms', view: 'cms' },
    应用: { path: 'app', view: '' },
    公众号: { path: 'wechat', view: '' },
    小程序: { path: 'mini', view: '' },
    APP: { path: 'app-client', view: '' },
    网页端: { path: 'pc', view: '' },
    移动端: { path: 'mobile', view: 'config' },
    设置: { path: 'sys', view: '' },
    维护: { path: 'maint', view: 'maint' }
}

// 少数页面无法只靠 url 推导：同一权限被多个菜单复用，或控制器名与页面目录不一致。
// key = `${url}|${name}`，只保留这些例外；新增页面优先按「控制器名/index」约定命名。
const ROUTE_OVERRIDES: Record<string, { path?: string; component?: string }> = {
    'admin.admin/lists|管理员列表': { path: 'index', component: 'admin/index/index' },
    'admin.role/lists|角色管理': { path: 'role', component: 'admin/role/index' },
    'admin.menu/lists|菜单管理': { path: 'menu', component: 'admin/menu/index' },
    'admin.log/lists|操作日志': { path: 'log', component: 'admin/log/index' },
    'admin.token/lists|登录设备': { path: 'token', component: 'admin/token/index' },
    'cms.category/lists|协议管理': { path: 'agreement', component: 'cms/agreement/index' },
    'cms.category/lists|单页管理': { path: 'page', component: 'cms/page/index' },
    'cms.tag/lists|自动内联': { path: 'inline', component: 'cms/inline/index' },
    'sys.config/website|网页端配置': { path: 'config', component: 'sys/config/index' },
    'sys.config/website|移动端': { path: 'mobile', component: 'sys/config/index' },
    'sys.file/lists|素材管理': { path: 'file', component: 'sys/file/index' },
    'maint.queue/lists|任务管理': { path: 'task', component: 'maint/task' },
    'maint.cron/lists|计划任务': { path: 'cron', component: 'maint/cron' },
    'maint.queueLog/lists|执行日志': { path: 'log', component: 'maint/log' },
    'sys.integration/options|集成中心': { path: 'index', component: 'sys/integration/index' },
    'maint.system/info|系统信息': { path: 'info', component: 'maint/info' }
}

// 去掉路由末尾的 /index，如 group/index -> group
export function normalizeMenuPath(paths = '') {
    return String(paths).replace(/\/index$/, '')
}

/** 后端菜单数据（admin_menu 行）转换为前端路由前的形状 */
export interface AdminMenuRoute {
    id: number
    pid: number
    name: string
    url: string
    icon: string
    type: string
    sort: string | number
    is_show: number
    children?: AdminMenuRoute[]
}

// 从权限地址里取控制器末段：admin.log/lists -> log，user.index/lists -> index
function controllerSegment(url = '') {
    const controller = String(url).split('/')[0] || ''
    return controller.split('.').pop() || ''
}

function overrideOf(route: AdminMenuRoute) {
    return ROUTE_OVERRIDES[`${route.url}|${route.name}`] || {}
}

function menuPathOf(route: AdminMenuRoute) {
    return overrideOf(route).path || controllerSegment(route.url) || `menu-${route.id}`
}

// 视图候选：先找「目录/控制器/index」，再找单页面「目录/控制器」
function viewCandidates(parentView: string, route: AdminMenuRoute) {
    const override = overrideOf(route)
    if (override.component) {
        return [override.component]
    }
    const segment = controllerSegment(route.url) || `menu-${route.id}`
    const base = parentView ? `${parentView}/${segment}` : segment
    return [`${base}/index`, base]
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

export function filterAsyncRoutes(
    routes: AdminMenuRoute[],
    firstRoute = true,
    parent: { path: string; view: string } = { path: '', view: '' }
): RouteRecordRaw[] {
    const records: RouteRecordRaw[] = []
    routes.forEach((route) => {
        const routeRecord = createRouteRecord(route, firstRoute, parent)
        // 菜单里指向不存在的视图时直接丢掉这一条，而不是整棵路由构建失败。
        // 历史菜单数据里混进过已下线模块的页面，一旦抛错会让权限守卫把状态清掉。
        if (!routeRecord) {
            return
        }
        if (route.children != null && route.children && route.children.length) {
            const catalog = CATALOG_META[route.name]
            const children = filterAsyncRoutes(route.children, false, {
                path: menuPathOf(route),
                view: catalog ? catalog.view : parent.view
            })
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
    firstRoute: boolean,
    parent: { path: string; view: string } = { path: '', view: '' }
): RouteRecordRaw | null {
    let menuPath = ''
    let view: RouteRecordRaw['component'] | null = null

    if (route.type === MenuEnum.CATALOGUE) {
        const catalog = CATALOG_META[route.name]
        menuPath = catalog ? catalog.path : `catalog-${route.id}`
    } else {
        menuPath = menuPathOf(route)
        view = resolveRouteView(viewCandidates(parent.view, route))
        if (!view) {
            console.warn(
                `[menu] 菜单「${route.name}」的权限地址 ${route.url} 未找到对应视图，已跳过`
            )
            return null
        }
    }

    const routeRecord: Partial<RouteRecordRaw> = {
        path: firstRoute ? `/${menuPath}` : menuPath,
        name: Symbol(menuPath),
        meta: {
            id: route.id,
            hidden: !route.is_show,
            title: route.name,
            perms: route.url,
            query: '',
            icon: route.icon,
            type: route.type,
            sort: Number(route.sort) || 0
        }
    }
    switch (route.type) {
        case MenuEnum.CATALOGUE:
            routeRecord.component = firstRoute ? LAYOUT : RouterView
            if (!route.children) {
                // 没有子项的终端目录（如「移动端」）直接挂它自己的配置页，
                // 否则只会渲染空 RouterView，点开是一片空白。
                const catalogView = CATALOG_META[route.name]?.view
                routeRecord.component = catalogView
                    ? resolveRouteView([catalogView]) || RouterView
                    : RouterView
            }
            break
        case MenuEnum.MENU: {
            // 一级菜单就是页面（如「主页」）时不再自套布局：布局统一由根记录 INDEX_ROUTE 提供，
            // 本记录作为它的子路由挂载（见 permission.ts），否则父路由与空路径子路由同 path，
            // matcher 会选中没有内容的父记录，进入 /admin/index 就是一片空白。
            routeRecord.component = view as RouteRecordRaw['component']
            break
        }
        default:
            return null
    }
    return routeRecord as RouteRecordRaw
}

// 动态加载组件。component 是 views 下的相对路径（不含 .vue）：
// 单页面写 website，目录页写 menu/index。
export function loadRouteView(component: string) {
    const exactKey = `/src/views/${component}.vue`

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
