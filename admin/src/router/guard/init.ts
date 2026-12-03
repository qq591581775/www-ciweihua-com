import type { Router } from 'vue-router'

import useAppStore from '@/stores/modules/app'

export default function createInitGuard(router: Router) {
    router.beforeEach(async () => {
        const appStore = useAppStore()
        if (Object.keys(appStore.config).length == 0) {
            try {
                // 获取配置（使用 configPromise 避免重复请求导致取消报错）
                const data: any = await appStore.getConfig()

                // 设置网站logo
                let favicon: HTMLLinkElement = document.querySelector('link[rel="icon"]')!
                if (favicon) {
                    favicon.href = data.favicon
                }
                favicon = document.createElement('link')
                favicon.rel = 'icon'
                favicon.href = data.favicon
                document.head.appendChild(favicon)
            } catch (e) {
                // 获取配置失败不影响导航
            }
        }
    })
}
