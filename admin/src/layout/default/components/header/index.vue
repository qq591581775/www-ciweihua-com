<template>
    <header class="header">
        <div class="navbar">
            <div class="flex flex-shrink-0">
                <div class="navbar-item">
                    <el-tooltip
                        class="box-item"
                        effect="dark"
                        :content="isCollapsed ? '展开菜单' : '收起菜单'"
                        placement="bottom"
                    >
                        <fold />
                    </el-tooltip>
                </div>
            </div>
            <!-- 选项卡并入顶部导航栏：占满中间空白，多标签横向滚动，不挤压两侧工具按钮 -->
            <div class="flex-1 min-w-0" v-if="settingStore.openMultipleTabs">
                <multiple-tabs />
            </div>
            <div class="flex-1" v-else></div>
            <div class="flex flex-shrink-0">
                <div class="navbar-item" v-if="!isMobile">
                    <el-tooltip class="box-item" effect="dark" content="打开首页" placement="bottom">
                        <open-home />
                    </el-tooltip>
                </div>
                <div class="navbar-item">
                    <el-tooltip class="box-item" effect="dark" content="刷新" placement="bottom">
                        <refresh />
                    </el-tooltip>
                </div>
                <div class="navbar-item" v-if="!isMobile">
                    <el-tooltip
                        class="box-item"
                        effect="dark"
                        :content="isFullscreen ? '退出全屏' : '全屏模式'"
                        placement="bottom"
                    >
                        <full-screen />
                    </el-tooltip>
                </div>
                <div class="navbar-item">
                    <user-drop-down />
                </div>
                <div class="navbar-item">
                    <el-tooltip
                        class="box-item"
                        effect="dark"
                        content="主题设置"
                        placement="bottom"
                    >
                        <setting />
                    </el-tooltip>
                </div>
            </div>
        </div>
    </header>
</template>

<script setup lang="ts">
import { useFullscreen } from '@vueuse/core'

import useAppStore from '@/stores/modules/app'
import useSettingStore from '@/stores/modules/setting'

import Setting from '../setting/index.vue'
import Fold from './fold.vue'
import FullScreen from './full-screen.vue'
import MultipleTabs from './multiple-tabs.vue'
import OpenHome from './open-home.vue'
import Refresh from './refresh.vue'
import UserDropDown from './user-drop-down.vue'

const appStore = useAppStore()
const isMobile = computed(() => appStore.isMobile)
const isCollapsed = computed(() => appStore.isCollapsed)
const settingStore = useSettingStore()
const { isFullscreen } = useFullscreen()
</script>

<style lang="scss">
.navbar {
    height: var(--navbar-height);
    // 选项卡已并入本行，原本由 .app-tabs 提供的上分隔线改由导航栏底部承担
    @apply flex px-2 bg-body border-b border-br;
    .navbar-item {
        @apply h-full flex justify-center items-center hover:bg-page;
    }

    // Element Plus 的 Tooltip / Dropdown 会给触发元素加 tabindex，鼠标悬停再移开时
    // 触发元素被程序化聚焦，浏览器默认的蓝色 focus 外框会残留成截图里的「蓝框」。
    // 这里只关掉顶部工具栏这类装饰性触发元素的外框，不影响表单输入框的键盘焦点样式。
    [tabindex]:focus,
    [tabindex]:focus-visible,
    .el-tooltip__trigger:focus,
    .el-tooltip__trigger:focus-visible,
    .el-dropdown:focus,
    .el-dropdown:focus-visible {
        outline: none;
    }
}
</style>
