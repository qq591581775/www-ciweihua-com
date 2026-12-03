<template>
    <div>
        <el-card class="!border-none mb-4" shadow="never">
            <div class="flex flex-wrap">
                <div class="w-1/2 md:w-1/4" v-for="item in statCards" :key="item.key">
                    <div class="leading-10">{{ item.label }}</div>
                    <div class="text-6xl">{{ stat[item.key] ?? 0 }}</div>
                </div>
            </div>
        </el-card>
        <el-card v-show="showSearch" class="!border-none mb-4" shadow="never">
            <div class="user-sub-search">
                <el-form
                    class="mb-[-16px] user-sub-search-fields"
                    :model="queryParams"
                    :inline="true"
                    label-width="100px"
                >
                    <el-form-item class="user-sub-search-item" label="标签名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入标签名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option
                                v-for="item in statusOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="ID">
                        <el-input
                            v-model="queryParams.id"
                            placeholder="请输入ID"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="创建时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                    <a
                        class="user-sub-search-toggle"
                        href="#"
                        @click.prevent="searchExpanded = !searchExpanded"
                    >
                        {{ searchExpanded ? '收起' : '展开' }}
                        <icon :name="searchExpanded ? 'el-icon-ArrowUp' : 'el-icon-ArrowDown'" :size="12" />
                    </a>
                </div>
            </div>
        </el-card>
        <el-card class="!border-none" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="refreshPage">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['cms.tag/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增标签
                    </el-button>
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="搜索" placement="top">
                        <el-button circle @click="showSearch = !showSearch">
                            <icon name="el-icon-Search" />
                        </el-button>
                    </el-tooltip>
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="refreshPage">
                            <icon name="el-icon-RefreshRight" />
                        </el-button>
                    </el-tooltip>
                    <export-data
                        :fetch-fun="apiCmsTagLists"
                        :params="queryParams"
                        :page-size="pager.size"
                    >
                        <template #trigger>
                            <el-tooltip content="导出" placement="top">
                                <el-button circle>
                                    <icon name="el-icon-Download" />
                                </el-button>
                            </el-tooltip>
                        </template>
                    </export-data>
                    <el-dropdown trigger="click" @command="handleDensity">
                        <el-button circle title="表格密度">
                            <icon name="el-icon-Rank" />
                        </el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item command="large">宽松</el-dropdown-item>
                                <el-dropdown-item command="default">默认</el-dropdown-item>
                                <el-dropdown-item command="small">紧凑</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                </div>
            </div>
            <el-table
                class="user-sub-table"
                :size="tableSize"
                v-loading="pager.loading"
                :data="pager.lists"
                @sort-change="handleSortChange"
            >
                <el-table-column
                    v-if="isColVisible('id')"
                    label="ID"
                    width="80"
                    fixed="left"
                    prop="id"
                    sortable="custom"
                />
                <el-table-column
                    v-if="isColVisible('name')"
                    label="标签名称"
                    min-width="180"
                    prop="name"
                    sortable="custom"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('sort')"
                    label="排序"
                    width="90"
                    prop="sort"
                    sortable="custom"
                    align="center"
                />
                <el-table-column v-if="isColVisible('inline')" label="自动内联" width="110" align="center">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_inline"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.tag/update']"
                            @change="handleInlineChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.tag/update']"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('times')"
                    label="创建时间 / 更新时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                创建时间：{{ row.create_time || '-' }}
                            </div>
                            <div>更新时间：{{ row.update_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.tag/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['cms.tag/delete']"
                            type="danger"
                            link
                            @click="handleDelete(row)"
                        >
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>
        <edit-popup
            v-if="showEdit"
            ref="editRef"
            :status-options="statusOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="cmsTagLists">
import {
    apiCmsTagDelete,
    apiCmsTagLists,
    apiCmsTagStat,
    apiCmsTagUpdate
} from '@/api/cms/tag'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

type TableSize = 'large' | 'default' | 'small'

const COLUMN_STORE_KEY = 'cms-tag-columns-v1'
const SIZE_STORE_KEY = 'cms-tag-table-size'

const statCards = [
    { key: 'total', label: '标签总数' },
    { key: 'show', label: '显示中' },
    { key: 'inline', label: '已开启内联' }
] as const
const stat = reactive<Record<string, number>>({})

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(false)
const statusOptions = ref<{ value: number; label: string; color: string }[]>([
    { value: 1, label: '显示', color: 'success' },
    { value: 0, label: '隐藏', color: 'info' }
])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'id', label: 'ID', visible: true },
    { key: 'name', label: '标签名称', visible: true },
    { key: 'sort', label: '排序', visible: true },
    { key: 'inline', label: '自动内联', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'times', label: '创建时间 / 更新时间', visible: true }
])

const isColVisible = (key: string) => {
    return columnOptions.value.find((col) => col.key === key)?.visible !== false
}

try {
    const savedSize = localStorage.getItem(SIZE_STORE_KEY)
    if (savedSize === 'large' || savedSize === 'default' || savedSize === 'small') {
        tableSize.value = savedSize
    }
    const savedColumns = localStorage.getItem(COLUMN_STORE_KEY)
    if (savedColumns) {
        const map = JSON.parse(savedColumns)
        columnOptions.value.forEach((col) => {
            if (typeof map[col.key] === 'boolean') {
                col.visible = map[col.key]
            }
        })
    }
} catch {}

watch(
    columnOptions,
    () => {
        const map: Record<string, boolean> = {}
        columnOptions.value.forEach((col) => {
            map[col.key] = col.visible
        })
        localStorage.setItem(COLUMN_STORE_KEY, JSON.stringify(map))
    },
    { deep: true }
)

const handleDensity = (size: TableSize) => {
    tableSize.value = size
    localStorage.setItem(SIZE_STORE_KEY, size)
}

const queryParams = reactive({
    id: '',
    name: '',
    status: '' as string | number,
    create_time_start: '',
    create_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiCmsTagLists,
    params: queryParams
})

const getStat = async () => {
    Object.assign(stat, await apiCmsTagStat())
}

const refreshPage = () => {
    getLists()
    getStat()
}

const handleSortChange = ({ prop, order }: { prop: string | null; order: string | null }) => {
    const sortField = order ? prop : 'id'
    if (!sortField) return
    queryParams.sort_field = sortField
    queryParams.sort_order = order === 'ascending' ? 'asc' : 'desc'
    resetPage()
}

const handleAdd = async () => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('add')
}

const handleEdit = async (row: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('edit')
    editRef.value?.setFormData(row)
}

const handleEditSuccess = () => {
    showEdit.value = false
    refreshPage()
}

const handleInlineChange = async (row: any) => {
    try {
        await apiCmsTagUpdate({
            id: row.id,
            update_field: 'is_inline',
            update_value: row.is_inline
        })
        getStat()
    } catch {
        row.is_inline = row.is_inline === 1 ? 0 : 1
    }
}

const handleStatusChange = async (row: any) => {
    try {
        await apiCmsTagUpdate({
            id: row.id,
            update_field: 'status',
            update_value: row.status
        })
        getStat()
    } catch {
        row.status = row.status === 1 ? 0 : 1
    }
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除标签「${row.name}」？`)
    await apiCmsTagDelete({ id: row.id })
    refreshPage()
}

onActivated(() => {
    refreshPage()
})

refreshPage()
</script>
