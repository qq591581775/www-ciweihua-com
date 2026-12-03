import { isObject } from '@vue/shared'
import { defineStore } from 'pinia'

import defaultSetting from '@/config/setting'
import { SETTING_KEY } from '@/enums/cacheEnums'
import cache from '@/utils/cache'
import { setTheme } from '@/utils/theme'

const storageSetting = cache.get(SETTING_KEY)

export const useSettingStore = defineStore({
    id: 'setting',
    state: () => {
        const state = {
            showDrawer: false,
            ...defaultSetting
        }
        // 只合并仍然存在的配置项：本地缓存里可能残留已下线的设置（如 showCrumb），
        // 直接 Object.assign 会把废弃字段重新带回 state 并一直写回缓存
        if (isObject(storageSetting)) {
            for (const key in defaultSetting) {
                if (key in storageSetting) {
                    ;(state as unknown as Record<string, unknown>)[key] = storageSetting[key]
                }
            }
            // 旧版侧栏默认色一次性迁移到参考图的石墨灰，避免老缓存把新默认值盖掉
            if ('#131b26' === storageSetting.sideDarkColor) {
                state.sideDarkColor = defaultSetting.sideDarkColor
            }
            // 主题色从石墨灰改回旧版蓝色：老缓存里的石墨灰一次性迁移，避免用户看不到新默认色
            if ('#1f2a37' === storageSetting.theme) {
                state.theme = defaultSetting.theme
            }
        }
        return state
    },
    actions: {
        // 设置布局设置
        setSetting(data: Record<string, any>) {
            const { key, value } = data
            if (this.hasOwnProperty(key)) {
                ;(this as unknown as Record<string, unknown>)[key] = value
            }
            const settings = Object.assign({}, this.$state)
            delete (settings as unknown as Record<string, unknown>)['showDrawer']
            cache.set(SETTING_KEY, settings)
        },
        // 设置主题色
        setTheme(isDark: boolean) {
            setTheme(
                {
                    primary: this.theme,
                    success: this.successTheme,
                    warning: this.warningTheme,
                    danger: this.dangerTheme,
                    error: this.errorTheme,
                    info: this.infoTheme
                },
                isDark
            )
        },
        resetTheme() {
            for (const key in defaultSetting) {
                const k = key as keyof typeof defaultSetting
                ;(this as unknown as Record<string, unknown>)[k] = defaultSetting[k]
            }
            cache.remove(SETTING_KEY)
        }
    }
})

export default useSettingStore
