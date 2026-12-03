<template>
    <div
        class="menu flex-1 min-h-0"
        :class="themeClass"
        :style="isCollapsed ? '' : `--aside-width: ${width}px`"
    >
        <el-scrollbar>
            <el-menu
                v-bind="config"
                :default-active="activeMenu"
                :collapse="isCollapsed"
                mode="vertical"
                :unique-opened="uniqueOpened"
                @select="$emit('select')"
            >
                <menu-item
                    v-for="route in routes"
                    :key="route.path"
                    :route="route"
                    :route-path="route.path"
                    :popper-class="themeClass"
                    :level="1"
                />
            </el-menu>
        </el-scrollbar>
    </div>
</template>

<script setup lang="ts">
import type { PropType } from 'vue'
import type { RouteRecordRaw } from 'vue-router'

import MenuItem from './menu-item.vue'

const props = defineProps({
    routes: {
        type: Object as PropType<RouteRecordRaw[]>
    },
    config: {
        type: Object
    },
    uniqueOpened: {
        type: Boolean,
        default: false
    },
    isCollapsed: {
        type: Boolean,
        default: false
    },
    theme: {
        type: String
    },
    width: {
        type: Number,
        default: 200
    }
})

defineEmits(['select'])

const route = useRoute()
const activeMenu = computed<string>(() => route.meta?.activeMenu || route.path)
const themeClass = computed(() => `theme-${props.theme}`)
</script>

<style lang="scss" scoped>
.menu {
    &.theme-dark {
        :deep(.el-menu-item),
        :deep(.el-sub-menu__title) {
            font-size: 15px;
            transition: background-color 0.2s ease;
        }
        .el-menu {
            :deep(.el-menu-item) {
                &.is-active {
                    background-color: #2d8cf0 !important;
                    border-color: #2d8cf0;
                    color: #fff !important;
                }
            }
        }
        /* 一级父菜单不跟随下级选中而高亮，只保留悬停反馈 */
        :deep(.el-sub-menu.is-top-level.is-active > .el-sub-menu__title) {
            background-color: transparent !important;
            border-bottom-color: transparent !important;
            color: var(--el-color-white) !important;
        }
        :deep(.el-sub-menu.is-top-level.is-active > .el-sub-menu__title:hover) {
            background-color: #363b47 !important;
            color: var(--el-color-white) !important;
        }
        :deep(.el-menu-item:hover),
        :deep(.el-sub-menu__title:hover) {
            background-color: #363b47;
        }
    }
    &.theme-light {
        :deep(.el-menu) {
            .el-menu-item {
                border-color: transparent;
                &.is-active {
                    @apply bg-primary-light-9 border-r-2 border-primary;
                }
            }
            /* 一级父菜单不跟随下级选中而高亮，只保留悬停反馈 */
            .el-sub-menu.is-top-level.is-active > .el-sub-menu__title {
                background-color: transparent !important;
                border-bottom-color: transparent !important;
                color: var(--el-menu-text-color) !important;
            }
            .el-sub-menu.is-top-level.is-active > .el-sub-menu__title:hover {
                color: var(--el-color-primary) !important;
            }
            .el-menu-item:hover,
            .el-sub-menu__title:hover {
                color: var(--el-color-primary);
            }
        }
    }
    .el-menu {
        border-right: none;
        &:not(.el-menu--collapse) {
            width: var(--aside-width);
        }
    }
}
</style>
