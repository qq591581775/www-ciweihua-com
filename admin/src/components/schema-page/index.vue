<template>
    <div class="schema-page">
        <el-card
            v-if="searchFields.length || $slots.toolbar"
            class="!border-none mb-3"
            shadow="never"
        >
            <div class="user-sub-search">
                <el-form
                    v-if="searchFields.length"
                    class="mb-[-16px] user-sub-search-fields"
                    :inline="true"
                    label-width="90px"
                    @submit.prevent
                >
                    <el-form-item
                        v-for="field in searchFields"
                        :key="field.prop"
                        class="user-sub-search-item"
                        :label="field.label"
                    >
                        <el-input
                            v-if="!field.type || field.type === 'input'"
                            v-model="query[field.prop]"
                            :placeholder="field.placeholder || `请输入${field.label}`"
                            clearable
                            @keyup.enter="resetPage"
                            @clear="resetPage"
                        />
                        <el-select
                            v-else-if="field.type === 'select'"
                            v-model="query[field.prop]"
                            :placeholder="field.placeholder || '全部'"
                            clearable
                            @change="resetPage"
                        >
                            <el-option
                                v-for="option in field.options || []"
                                :key="String(option.value)"
                                :label="option.label"
                                :value="option.value"
                            />
                        </el-select>
                        <el-input-number
                            v-else-if="field.type === 'number'"
                            v-model="query[field.prop]"
                            :controls="false"
                            :placeholder="field.placeholder"
                        />
                        <el-date-picker
                            v-else-if="field.type === 'date'"
                            v-model="query[field.prop]"
                            type="date"
                            value-format="YYYY-MM-DD"
                            :placeholder="field.placeholder || '请选择日期'"
                            clearable
                            @change="resetPage"
                        />
                        <daterange-picker
                            v-else-if="field.type === 'daterange'"
                            v-model:startTime="query[rangeKeys(field).start]"
                            v-model:endTime="query[rangeKeys(field).end]"
                        />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <slot name="toolbar" />
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetQuery">重置</el-button>
                </div>
            </div>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <div v-if="topActions.length" class="flex flex-wrap gap-2 mb-3">
                <el-button
                    v-for="action in topActions"
                    :key="action.action"
                    :type="action.theme || 'primary'"
                    @click="onTopAction(action)"
                >
                    {{ action.label }}
                </el-button>
            </div>
            <schema-table
                :columns="columns"
                :data="pager.lists"
                :row-actions="rowActions"
                
                :loading="pager.loading"
                :row-key="rowKey"
                @row-action="onRowAction"
                @switch-change="emit('switch-change', $event)"
                @sort-change="onSortChange"
                @selection-change="onSelectionChange"
            />
            <div class="flex justify-end mt-4">
                <!-- pagination 只修改传入对象的 page/size 属性，不替换整个对象，用单向绑定即可 -->
                <pagination :model-value="pager" @change="getLists" />
            </div>
        </el-card>
    </div>
</template>

<script setup lang="ts">
/**
 * Schema 驱动列表页：对应 CRMEB `SchemaPage/templates/ListTemplate.vue`
 *
 * 差异：页面用 TS 直接声明 columns / searchFields / actions（不拉后端 schema），
 * 数据由 fetch 回调注入（契约与 usePaging 一致：page_no / page_size → { lists, count }），
 * 表单抽屉(form-create)、i18n、wangEditor、后端网关等 CRMEB 私有依赖全部去掉。
 * 顶部/批量/行操作统一走 utils/schemaAction 的确认交互，业务由父页面通过事件处理。
 */
import { onMounted, reactive, ref } from 'vue'

import SchemaTable from '@/components/schema-table/index.vue'
import {
    buildInitialQuery,
    type SchemaAction,
    type SchemaColumn,
    type SchemaSearchField
} from '@/utils/schema'
import { runAction } from '@/utils/schemaAction'

interface Props {
    columns: SchemaColumn[]
    searchFields?: SchemaSearchField[]
    rowActions?: SchemaAction[]
    topActions?: SchemaAction[]
    fetch: (params: Record<string, any>) => Promise<any>
    initialQuery?: Record<string, any>
    pageSize?: number
    rowKey?: string
    immediate?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    searchFields: () => [],
    rowActions: () => [],
    topActions: () => [],
    initialQuery: () => ({}),
    pageSize: 15,
    rowKey: 'id',
    immediate: true
})

const emit = defineEmits<{
    (e: 'action', payload: { action: SchemaAction; rows: Record<string, any>[] }): void
    (e: 'row-action', payload: { action: SchemaAction; row: Record<string, any> }): void
    (
        e: 'switch-change',
        payload: { column: SchemaColumn; row: Record<string, any>; value: any }
    ): void
    (e: 'loaded', rows: Record<string, any>[]): void
    (e: 'error', error: unknown): void
}>()

const initialQuery = buildInitialQuery(props.searchFields, props.initialQuery)
const query = reactive<Record<string, any>>({ ...initialQuery })
const pager = reactive({
    page: 1,
    size: props.pageSize,
    count: 0,
    loading: false,
    lists: [] as Record<string, any>[]
})
const order = ref<Record<string, string>>({})
const selectedRows = ref<Record<string, any>[]>([])

const rangeKeys = (field: SchemaSearchField) => ({
    start: field.startKey || `${field.prop}_start`,
    end: field.endKey || `${field.prop}_end`
})

const getLists = async () => {
    pager.loading = true
    try {
        const [sortField] = Object.keys(order.value)
        const sortParams = sortField
            ? { sort_field: sortField, sort_order: order.value[sortField] }
            : {}
        const res = await props.fetch({
            page_no: pager.page,
            page_size: pager.size,
            ...query,
            ...sortParams
        })
        pager.lists = res?.lists ?? []
        pager.count = res?.count ?? 0
        emit('loaded', pager.lists)
    } catch (error) {
        pager.lists = []
        pager.count = 0
        emit('error', error)
    } finally {
        pager.loading = false
    }
}

const resetPage = () => {
    pager.page = 1
    getLists()
}

const resetQuery = () => {
    Object.assign(query, initialQuery)
    selectedRows.value = []
    resetPage()
}

const onSortChange = (payload: { prop: string | null; order: Record<string, string> }) => {
    order.value = payload.order
    resetPage()
}

const onSelectionChange = (rows: Record<string, any>[]) => {
    selectedRows.value = rows
}

const onTopAction = (action: SchemaAction) =>
    runAction(action, () => emit('action', { action, rows: [] }))

const onBatchAction = (action: SchemaAction) =>
    runAction(action, () => emit('action', { action, rows: [...selectedRows.value] }))

const onRowAction = (payload: { action: SchemaAction; row: Record<string, any> }) =>
    runAction(payload.action, () => emit('row-action', payload))

onMounted(() => {
    if (props.immediate) getLists()
})

defineExpose({
    getLists,
    refresh: getLists,
    resetPage,
    resetQuery,
    query,
    pager,
    selectedRows
})
</script>
