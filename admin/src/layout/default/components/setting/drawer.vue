<template>
    <div class="setting-drawer">
        <el-drawer
            v-model="showSetting"
            append-to-body
            direction="rtl"
            size="250px"
            title="主题设置"
        >
            <div class="h-full flex flex-col">
                <div class="setting-item mb-5">
                    <span class="text-tx-secondary">风格设置</span>
                    <div class="flex mt-4 cursor-pointer">
                        <div
                            class="mr-4 flex relative text-primary"
                            v-for="item in sideThemeList"
                            :key="item.type"
                            @click="sideTheme = item.type"
                        >
                            <img :src="item.image" width="52" height="36" />
                            <icon
                                v-if="sideTheme == item.type"
                                class="icon-select"
                                name="el-icon-Select"
                            />
                        </div>
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <span class="text-tx-secondary">主题颜色</span>
                    <div>
                        <el-color-picker v-model="theme" :predefine="predefineColors" />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <span class="text-tx-secondary">开启黑暗模式</span>
                    <div>
                        <el-switch :model-value="isDark" @change="toggleDark" />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <span class="text-tx-secondary">开启多页签栏</span>
                    <div>
                        <el-switch
                            v-model="openMultipleTabs"
                            :active-value="true"
                            :inactive-value="false"
                        />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <span class="text-tx-secondary">只展开一个一级菜单</span>
                    <div>
                        <el-switch
                            v-model="isUniqueOpened"
                            :active-value="true"
                            :inactive-value="false"
                        />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <div class="text-tx-secondary flex-none mr-3">菜单栏宽度</div>
                    <div>
                        <el-input-number v-model="sideWidth" :min="180" :max="250" />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <div class="text-tx-secondary flex-none mr-3">显示LOGO</div>
                    <div>
                        <el-switch
                            v-model="showLogo"
                            :active-value="true"
                            :inactive-value="false"
                        />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <div class="text-tx-secondary flex-none mr-3">开启高级搜索区域</div>
                    <div>
                        <el-switch
                            v-model="defaultShowSearch"
                            :active-value="true"
                            :inactive-value="false"
                        />
                    </div>
                </div>
                <div class="setting-item mb-5 flex justify-between items-center">
                    <div class="text-tx-secondary flex-none mr-3">开启温馨提示区域</div>
                    <div>
                        <el-switch
                            v-model="defaultShowNotice"
                            :active-value="true"
                            :inactive-value="false"
                        />
                    </div>
                </div>
                <div class="setting-item flex justify-between items-center mt-auto">
                    <el-button @click="resetTheme" class="w-full">重置主题</el-button>
                </div>
            </div>
        </el-drawer>
    </div>
</template>

<script setup lang="ts">
import { useDark, useToggle } from '@vueuse/core'

import theme_dark from '@/assets/images/theme_black.png'
import theme_light from '@/assets/images/theme_white.png'
import { DEFAULT_SHOW_NOTICE_COOKIE, DEFAULT_SHOW_SEARCH_COOKIE } from '@/config/storageKeys'
import useSettingStore from '@/stores/modules/setting'
import { setCookie, useDefaultShowNotice, useDefaultShowSearch } from '@/utils/cookie'

const settingStore = useSettingStore()
const predefineColors = ref(['#409EFF', '#28C76F', '#EA5455', '#FF9F43', '#01CFE8', '#4A5DFF'])
const sideThemeList = [
    {
        type: 'dark',
        image: theme_dark
    },
    {
        type: 'light',
        image: theme_light
    }
]

const sideTheme = computed({
    get() {
        return settingStore.sideTheme
    },
    set(value) {
        settingStore.setSetting({
            key: 'sideTheme',
            value
        })
    }
})

const openMultipleTabs = computed({
    get() {
        return settingStore.openMultipleTabs
    },
    set(value) {
        settingStore.setSetting({
            key: 'openMultipleTabs',
            value
        })
    }
})

const isUniqueOpened = computed({
    get() {
        return settingStore.isUniqueOpened
    },
    set(value) {
        settingStore.setSetting({
            key: 'isUniqueOpened',
            value
        })
    }
})

const sideWidth = computed({
    get() {
        return settingStore.sideWidth
    },
    set(value) {
        settingStore.setSetting({
            key: 'sideWidth',
            value
        })
    }
})
const showSetting = computed({
    get() {
        return settingStore.showDrawer
    },
    set(value) {
        settingStore.setSetting({
            key: 'showDrawer',
            value
        })
    }
})
const theme = computed({
    get() {
        return settingStore.theme
    },
    set(value) {
        settingStore.setSetting({
            key: 'theme',
            value
        })
        themeChange()
    }
})

const showLogo = computed({
    get() {
        return settingStore.showLogo
    },
    set(value) {
        settingStore.setSetting({
            key: 'showLogo',
            value
        })
    }
})

// 全局默认开关走 cookie（不随本地缓存清空）：控制各列表页初始的搜索区 / 温馨提示显隐。
// 用响应式 ref 包裹，切换后所有已挂载列表页立即生效（不刷新页面）
const defaultShowSearch = computed({
    get() {
        return useDefaultShowSearch().value
    },
    set(value) {
        setCookie(DEFAULT_SHOW_SEARCH_COOKIE, value ? '1' : '0')
    }
})
const defaultShowNotice = computed({
    get() {
        return useDefaultShowNotice().value
    },
    set(value) {
        setCookie(DEFAULT_SHOW_NOTICE_COOKIE, value ? '1' : '0')
    }
})

const isDark = useDark()
const themeChange = () => {
    settingStore.setTheme(isDark.value)
}

const toggleDark = () => {
    useToggle(isDark)()
    themeChange()
}
const resetTheme = () => {
    isDark.value = false
    settingStore.resetTheme()
    themeChange()
}
</script>

<style lang="scss" scoped>
.icon-select {
    @apply absolute left-1/2 top-1/2;
    transform: translate(-50%, -50%);
}
</style>
