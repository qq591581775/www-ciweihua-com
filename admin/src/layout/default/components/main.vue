<template>
    <main class="main-wrap h-full bg-page">
        <el-scrollbar>
            <div class="p-3">
                <!-- 温馨提示统一在布局层渲染：凡经 router-view 进入的路由页面自动带提示，
                     弹窗 / 抽屉（detail / edit / auth 等）不是路由页面，天然不会被重复渲染。
                     page-notice 内部按当前 route.meta.notice 自动读取，无配置则整块不渲染。 -->
                <page-notice />
                <router-view v-if="isRouteShow" v-slot="{ Component, route }">
                    <keep-alive :include="includeList" :max="20">
                        <component :is="Component" :key="route.fullPath" />
                    </keep-alive>
                </router-view>
            </div>
        </el-scrollbar>
    </main>
</template>

<script setup lang="ts">
import useAppStore from '@/stores/modules/app'
import useTabsStore from '@/stores/modules/multipleTabs'
import useSettingStore from '@/stores/modules/setting'

const appStore = useAppStore()
const tabsStore = useTabsStore()
const settingStore = useSettingStore()
const isRouteShow = computed(() => appStore.isRouteShow)
const includeList = computed(() => (settingStore.openMultipleTabs ? tabsStore.getCacheTabList : []))
</script>

<style></style>
