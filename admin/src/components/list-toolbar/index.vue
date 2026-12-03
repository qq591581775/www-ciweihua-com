<!-- 列表页右上角公共操作按钮组：快捷搜索 / 搜索切换 / 刷新 / 全屏 / 导出 / 表格密度 / 列设置。
     快捷搜索框按需内置（提供 quickPlaceholder 渲染快捷搜索），表格专属按钮由 showTableTools 控制显隐，
     密度、列设置、快捷关键词均由父组件持有（v-model / prop），保持现有数据流与持久化逻辑不变。
     其余差异内容用插槽扩展：prepend 在快捷搜索前，append 在列设置后。 -->
<template>
    <div class="flex items-center space-x-2 shrink-0">
        <slot name="prepend" />
        <!-- 快捷搜索：提供 quickPlaceholder 即始终渲染（表格页才展示，非表格页无快捷搜索），回车提交（quickSearch 事件），清空亦提交 -->
        <el-input
            v-if="showTableTools && quickPlaceholder !== undefined"
            v-model="quickKeywordModel"
            class="user-sub-quick-search"
            :placeholder="quickPlaceholder"
            clearable
            @keyup.enter="emit('quickSearch')"
            @clear="emit('quickSearch')"
        />
        <!-- 搜索切换：仅表格页需要（非表格页无搜索区），回车提交（quickSearch 事件）在快捷搜索框 -->
        <el-tooltip v-if="showTableTools" content="搜索" placement="top">
            <el-button circle @click="showSearch = !showSearch"><icon name="el-icon-Search" /></el-button>
        </el-tooltip>
        <el-tooltip content="刷新" placement="top">
            <el-button circle @click="emit('refresh')"><icon name="el-icon-RefreshRight" /></el-button>
        </el-tooltip>
        <!-- 全屏按钮：控制当前页面内容卡片最大化（表格页/非表格页通用，父页面卡片绑定 .table-fullscreen 生效） -->
        <el-tooltip v-if="showFullscreen" :content="appStore.mainFullscreen ? '退出全屏' : '全屏'" placement="top">
            <el-button circle @click="appStore.toggleMainFullscreen()">
                <icon :name="appStore.mainFullscreen ? 'el-icon-CopyDocument' : 'el-icon-FullScreen'" />
            </el-button>
        </el-tooltip>
        <slot name="beforeExport" />
        <template v-if="showTableTools">
            <export-data :fetch-fun="exportFetchFun" :params="exportParams" :page-size="exportPageSize">
                <template #trigger>
                    <el-tooltip content="导出" placement="top">
                        <el-button circle><icon name="el-icon-Download" /></el-button>
                    </el-tooltip>
                </template>
            </export-data>
            <el-dropdown trigger="click" @command="handleDensity">
                <el-button circle title="表格密度"><icon name="el-icon-Rank" /></el-button>
                <template #dropdown>
                    <el-dropdown-menu>
                        <el-dropdown-item command="large">宽松</el-dropdown-item>
                        <el-dropdown-item command="default">默认</el-dropdown-item>
                        <el-dropdown-item command="small">紧凑</el-dropdown-item>
                    </el-dropdown-menu>
                </template>
            </el-dropdown>
            <el-dropdown trigger="click" :hide-on-click="false">
                <el-button circle title="列设置"><icon name="el-icon-Setting" /></el-button>
                <template #dropdown>
                    <div class="column-setting" @click.stop>
                        <el-checkbox v-for="col in columnOptions" :key="col.key" v-model="col.visible">
                            {{ col.label }}
                        </el-checkbox>
                    </div>
                </template>
            </el-dropdown>
        </template>
        <slot name="append" />
    </div>
</template>

<script setup lang="ts" name="ListToolbar">
import { computed } from 'vue'
import useAppStore from '@/stores/modules/app'

type TableSize = 'large' | 'default' | 'small'

interface ColumnOption {
    key: string
    label: string
    visible: boolean
}

interface Props {
    // 搜索区显隐（v-model:showSearch，仅表格页需要）
    showSearch?: boolean
    // 表格密度（v-model:density，仅表格页需要）
    density?: TableSize
    // 列设置项（仅表格页需要）
    columnOptions?: ColumnOption[]
    // 导出参数（仅表格页需要）
    exportFetchFun?: (...args: any[]) => Promise<any>
    exportParams?: Record<string, any>
    exportPageSize?: number
    // 快捷搜索框：提供 quickPlaceholder 即渲染（高级搜索隐藏时显示），关键词走 v-model:quickKeyword
    quickKeyword?: string
    quickPlaceholder?: string
    // 表格专属按钮按需显隐：非表格页传 false，隐藏搜索切换/导出/密度/列设置/快捷搜索（保留刷新/全屏）
    showTableTools?: boolean
    // 全屏按钮显隐：非表格页无表格卡片可全屏，传 false 隐藏
    showFullscreen?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    showSearch: false,
    density: 'default',
    columnOptions: () => [],
    exportFetchFun: undefined,
    exportParams: () => ({}),
    exportPageSize: 20,
    quickKeyword: '',
    quickPlaceholder: undefined,
    showTableTools: true,
    showFullscreen: true
})

const emit = defineEmits<{
    (e: 'update:showSearch', value: boolean): void
    (e: 'update:density', value: TableSize): void
    (e: 'refresh'): void
    (e: 'update:quickKeyword', value: string): void
    (e: 'quickSearch'): void
}>()

const route = useRoute()
// 主内容区全屏状态（所有页面共享）
const appStore = useAppStore()

const showSearch = computed({
    get: () => props.showSearch,
    set: (val) => emit('update:showSearch', val)
})

const quickKeywordModel = computed({
    get: () => props.quickKeyword,
    set: (val) => emit('update:quickKeyword', val)
})

const handleDensity = (size: TableSize) => {
    emit('update:density', size)
}
</script>

<style lang="scss" scoped></style>
