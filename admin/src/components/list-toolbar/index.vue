<!-- 列表页右上角公共操作按钮组：刷新 / 导出 / 表格密度 / 列设置。
     快捷搜索、搜索切换、全屏三个入口已按统一口径移除：搜索统一走页面顶部的高级筛选卡片，
     全屏不再提供，避免同一功能多处入口。
     因此 showSearch / quickKeyword / showFullscreen 等 props 与事件仅作兼容保留，模板不再渲染对应控件。
     其余差异内容用插槽扩展：prepend 在最前，append 在列设置后。 -->
<template>
    <div class="flex items-center space-x-2 shrink-0">
        <slot name="prepend" />
        <el-tooltip content="刷新" placement="top">
            <el-button circle @click="emit('refresh')"><icon name="el-icon-RefreshRight" /></el-button>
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
type TableSize = 'large' | 'default' | 'small'

interface ColumnOption {
    key: string
    label: string
    visible: boolean
}

interface Props {
    // 以下三个 prop 仅为兼容既有页面调用保留，模板已不再渲染对应控件
    showSearch?: boolean
    quickKeyword?: string
    quickPlaceholder?: string
    showFullscreen?: boolean
    // 表格密度（v-model:density）
    density?: TableSize
    // 列设置项
    columnOptions?: ColumnOption[]
    // 导出参数
    exportFetchFun?: (...args: any[]) => Promise<any>
    exportParams?: Record<string, any>
    exportPageSize?: number
    // 表格专属按钮显隐：非表格页传 false，隐藏导出/密度/列设置
    showTableTools?: boolean
}

withDefaults(defineProps<Props>(), {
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

const handleDensity = (size: TableSize) => {
    emit('update:density', size)
}
</script>

<style lang="scss" scoped></style>
