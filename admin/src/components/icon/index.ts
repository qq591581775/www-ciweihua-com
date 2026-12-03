import * as ElementPlusIcons from '@element-plus/icons-vue'
import localIconsName from 'virtual:svg-icons-names'
import type { App } from 'vue'

export const LOCAL_ICON_PREFIX = 'local-icon-'
export const EL_ICON_PREFIX = 'el-icon-'

const elIconsName: string[] = []

for (const [, component] of Object.entries(ElementPlusIcons)) {
    elIconsName.push(`${EL_ICON_PREFIX}${component.name}`)
}

export function getElementPlusIconNames() {
    return elIconsName
}
export function getLocalIconNames() {
    return localIconsName
}

/**
 * icon 组件用 resolveComponent(name) 动态解析图标，依赖这里把全部图标注册成全局组件。
 * 由 main.ts 显式调用，不可省略。
 */
export function registerElementPlusIcons(app: App<Element>) {
    for (const [key, component] of Object.entries(ElementPlusIcons)) {
        app.component(key, component)
    }
}
