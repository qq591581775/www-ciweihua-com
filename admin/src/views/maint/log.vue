<!-- 系统 > 消息队列 > 执行日志 -->
<!-- 列表结构用 schema-page 声明：列、搜索项与顶部动作都是配置，分页/请求/重置由组件统一处理 -->
<template>
    <div>
        <schema-page
            ref="schemaRef"
            :columns="columns"
            :search-fields="searchFields"
            :top-actions="topActions"
            :initial-query="initialQuery"
            :fetch="fetchLists"
            @action="onAction"
        />
    </div>
</template>

<script lang="ts" setup name="adminQueueLog">
import { shallowRef } from 'vue'

import { apiQueueLogLists } from '@/api/maint/queueLog'
import type { SchemaAction, SchemaColumn, SchemaSearchField } from '@/utils/schema'

const schemaRef = shallowRef<{ refresh: () => void }>()

const columns: SchemaColumn[] = [
    { prop: 'id', label: 'ID', width: 90 },
    { prop: 'task_id', label: '任务ID', width: 110 },
    { prop: 'queue', label: '队列', minWidth: 120 },
    { prop: 'status_desc', label: '状态', width: 100 },
    { prop: 'message', label: '信息', minWidth: 240, type: 'ellipsis' },
    { prop: 'create_time', label: '时间', width: 180, type: 'datetime' }
]

const searchFields: SchemaSearchField[] = [
    {
        prop: 'status',
        label: '状态',
        type: 'select',
        placeholder: '全部状态',
        options: [
            { label: '入队', value: 0 },
            { label: '开始', value: 1 },
            { label: '成功', value: 2 },
            { label: '失败', value: 3 }
        ]
    },
    { prop: 'queue', label: '队列名', type: 'input', placeholder: '按队列名搜索' }
]

const topActions: SchemaAction[] = [{ action: 'refresh', label: '刷新' }]

// 状态未选择时保持 undefined（与改造前的请求参数一致，不向后端传空串）
const initialQuery = { status: undefined }

const fetchLists = (params: Record<string, any>) => apiQueueLogLists(params)

const onAction = ({ action }: { action: SchemaAction }) => {
    if (action.action === 'refresh') schemaRef.value?.refresh()
}
</script>
