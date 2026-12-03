import { defineStore } from 'pinia'

import { apiConfigGet } from '@/api/index'
import { COLLAPSED_KEY } from '@/enums/cacheEnums'
import cache from '@/utils/cache'

interface AppSate {
    config: Record<string, any>
    isMobile: boolean
    isCollapsed: boolean
    isRouteShow: boolean
    mainFullscreen: boolean
}

// 模块级变量，避免 Pinia 响应式系统对 Promise 的影响
let configPromise: Promise<any> | null = null

const useAppStore = defineStore({
    id: 'app',
    state: (): AppSate => {
        const savedCollapsed = cache.get(COLLAPSED_KEY)
        return {
            config: {},
            isMobile: true,
            isCollapsed: savedCollapsed !== null ? savedCollapsed : false,
            isRouteShow: true,
            mainFullscreen: false
        }
    },
    actions: {
        getImageUrl(url: string) {
            if (!url) return ''
            // 已经是完整地址就直接用，避免再次拼域名；相对路径才补存储域名
            return /^(https?:)?\/\//.test(url) ? url : `${this.config.oss_domain}${url}`
        },
        getConfig() {
            if (configPromise) {
                return configPromise
            }
            configPromise = new Promise((resolve, reject) => {
                apiConfigGet()
                    .then((data) => {
                        this.config = data
                        configPromise = null
                        resolve(data)
                    })
                    .catch((err) => {
                        configPromise = null
                        reject(err)
                    })
            })
            return configPromise
        },
        setMobile(value: boolean) {
            this.isMobile = value
        },
        toggleCollapsed(toggle?: boolean) {
            this.isCollapsed = toggle ?? !this.isCollapsed
            // 用户手动点击收起/展开菜单按钮时持久化（toggle为undefined表示来自fold.vue的点击）
            if (toggle === undefined) {
                cache.set(COLLAPSED_KEY, this.isCollapsed)
            }
        },
        toggleMainFullscreen() {
            this.mainFullscreen = !this.mainFullscreen
        },
        refreshView() {
            this.isRouteShow = false
            nextTick(() => {
                this.isRouteShow = true
            })
        }
    }
})

export default useAppStore
