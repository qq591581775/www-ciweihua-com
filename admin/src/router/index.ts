import { createRouter, createWebHistory } from 'vue-router'

import useUserStore from '@/stores/modules/user'

import { constantRoutes, INDEX_ROUTE_NAME } from './routes'

// 动态菜单路由构造拆到 ./menu（模块片段），此处保留原有对外 API，
// 让 permission / stores / views 等仍可从 '@/router' 引入，无需逐个改 import。
export {
    normalizeMenuPath,
    filterAsyncRoutes,
    createRouteRecord,
    loadRouteView,
    findFirstValidRoute,
    type AdminMenuRoute
} from './menu'

// 重置路由
export function resetRouter() {
    router.removeRoute(INDEX_ROUTE_NAME)
    const { routes } = useUserStore()
    routes.forEach((route) => {
        const name = route.name
        if (name && router.hasRoute(name)) {
            router.removeRoute(name)
        }
    })
}

const router = createRouter({
    history: createWebHistory(import.meta.env.BASE_URL),
    routes: constantRoutes
})

export default router
