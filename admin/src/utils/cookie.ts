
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
}

