import type { Router } from 'vue-router'

import createInitGuard from './init'

// 守卫显式注册，新增守卫时在此追加一行即可（原先用 glob 自动扫描，顺序不可控）
export function registerRouteGuard(router: Router) {
    createInitGuard(router)
}
