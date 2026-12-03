import * as ElementPlusIcons from '@element-plus/icons-vue'
import { describe, expect, it, vi } from 'vitest'
import type { App } from 'vue'

import {
    EL_ICON_PREFIX,
    getElementPlusIconNames,
    getLocalIconNames,
    registerElementPlusIcons
} from '@/components/icon'

describe('图标注册与名称列表', () => {
    it('把全部 Element Plus 图标注册为全局组件', () => {
        const component = vi.fn()
        registerElementPlusIcons({ component } as unknown as App<Element>)

        const names = Object.keys(ElementPlusIcons)
        expect(component).toHaveBeenCalledTimes(names.length)
        expect(component.mock.calls.map((call) => call[0])).toEqual(names)
    })

    it('图标名称列表与图标数量一致且带 el-icon- 前缀', () => {
        const names = getElementPlusIconNames()
        expect(names).toHaveLength(Object.keys(ElementPlusIcons).length)
        expect(names.every((name) => name.startsWith(EL_ICON_PREFIX))).toBe(true)
        expect(new Set(names).size).toBe(names.length)
    })

    it('本地图标名来自虚拟模块', () => {
        expect(getLocalIconNames()).toEqual(['local-icon-list', 'local-icon-plus'])
    })
})
