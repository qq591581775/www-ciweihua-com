<template>
    <el-table
        class="user-sub-table"
        v-loading="loading"
        :data="data"
        :row-key="rowKey"
        stripe
        @sort-change="onSortChange"
        @selection-change="onSelectionChange"
    >
        <el-table-column
            v-for="column in normalizedColumns"
            :key="column.prop"
            :prop="column.prop"
            :label="column.label"
            :width="column.width"
            :min-width="column.minWidth"
            :align="column.align"
            :fixed="column.fixed"
            :show-overflow-tooltip="column.type === 'ellipsis'"
            :sortable="column.sortable ? 'custom' : false"
        >
            <template #default="{ row }">
                <schema-cell
                    :column="column"
                    :row="row"
                    @switch-change="emit('switch-change', $event)"
                />
            </template>
        </el-table-column>
        <el-table-column v-if="rowActions.length" label="操作" :width="actionWidth" fixed="right">
            <template #default="{ row }">
                <template v-for="(action, index) in visibleActions(row)" :key="action.action">
                    <el-divider v-if="index > 0" direction="vertical" />
                    <a class="schema-table__link" @click="emit('row-action', { action, row })">
                        {{ action.label }}
                    </a>
                </template>
            </template>
        </el-table-column>
        <template #empty>
            <el-empty description="暂无数据" :image-size="90" />
        </template>
    </el-table>
</template>

<script setup lang="ts">
/** Schema 表格：对应 CRMEB `SchemaTable`，列渲染交给 schema-cell，事件全部透传给 schema-page */
import { computed } from 'vue'

import SchemaCell from '@/components/schema-cell/index.vue'
import {
    actionColumnWidth,
    isActionVisible,
    normalizeColumns,
    type SchemaAction,
    type SchemaColumn
} from '@/utils/schema'

interface Props {
    columns: SchemaColumn[]
    data?: Record<string, any>[]
    rowActions?: SchemaAction[]
    loading?: boolean
    rowKey?: string
}

const props = withDefaults(defineProps<Props>(), {
    data: () => [],
    rowActions: () => [],
    loading: false,
    rowKey: 'id'
})

const emit = defineEmits<{
    (e: 'row-action', payload: { action: SchemaAction; row: Record<string, any> }): void
    (
        e: 'switch-change',
        payload: { column: SchemaColumn; row: Record<string, any>; value: any }
    ): void
    (e: 'sort-change', payload: { prop: string | null; order: Record<string, string> }): void
    (e: 'selection-change', rows: Record<string, any>[]): void
}>()

const normalizedColumns = computed(() => normalizeColumns(props.columns))
const actionWidth = computed(() => actionColumnWidth(props.rowActions))
const visibleActions = (row: Record<string, any>) =>
    props.rowActions.filter((action) => isActionVisible(action, row))

const onSortChange = ({ prop, order }: { prop: string | null; order: string | null }) => {
    emit('sort-change', {
        prop,
        order: order ? { [String(prop)]: order === 'ascending' ? 'asc' : 'desc' } : {}
    })
}
const onSelectionChange = (rows: Record<string, any>[]) => emit('selection-change', rows)
</script>

<style scoped lang="scss">
.schema-table__link {
    color: var(--el-color-primary);
    cursor: pointer;
}
</style>
