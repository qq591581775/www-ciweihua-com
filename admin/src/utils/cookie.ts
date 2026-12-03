import { ref, type Ref } from 'vue'
import {
    DEFAULT_SHOW_NOTICE_COOKIE,
    DEFAULT_SHOW_SEARCH_COOKIE
} from '@/config/storageKeys'

// 轻量 Cookie 读写：后台无需引入 js-cookie，直接按文档.cookie 读写即可
// 默认 1 年过期，path=/ 保证全站可用

/**
 * 读取 Cookie 值，不存在返回空字符串
 *
 * @param name Cookie 键名
 * @return string
 */
export function getCookie(name: string): string {
    const match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'))
    return match ? decodeURIComponent(match[1]) : ''
}

/**
 * 写入 Cookie
 *
 * @param name   Cookie 键名
 * @param value  Cookie 值
 * @param days   有效天数（默认 365）
 */
export function setCookie(name: string, value: string, days = 365): void {
    const expires = new Date(Date.now() + days * 24 * 60 * 60 * 1000).toUTCString()
    document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/`
    // 同步响应式全局默认值，让已挂载的列表页立即生效
    syncDefaultRef(name, value)
}

// 响应式全局默认：同一标签页内共享一个 ref，改一处（主题设置开关）所有列表页立即联动。
// cookie 负责跨会话持久化，ref 负责本页内实时响应。
const defaultShowSearch = ref(getCookie(DEFAULT_SHOW_SEARCH_COOKIE) === '1')
const defaultShowNotice = ref(getCookie(DEFAULT_SHOW_NOTICE_COOKIE) === '1')

function syncDefaultRef(name: string, value: string): void {
    if (name === DEFAULT_SHOW_SEARCH_COOKIE) {
        defaultShowSearch.value = value === '1'
    } else if (name === DEFAULT_SHOW_NOTICE_COOKIE) {
        defaultShowNotice.value = value === '1'
    }
}

/**
 * 全局默认是否开启搜索区域（响应式）
 *
 * @return Ref<boolean>
 */
export function useDefaultShowSearch(): Ref<boolean> {
    return defaultShowSearch
}

/**
 * 全局默认是否开启温馨提示区域（响应式）
 *
 * @return Ref<boolean>
 */
export function useDefaultShowNotice(): Ref<boolean> {
    return defaultShowNotice
}
