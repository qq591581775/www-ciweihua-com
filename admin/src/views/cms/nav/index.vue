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
                    <el-form-item class="user-sub-search-item" label="导航名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入导航名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="位置">
                        <el-select v-model="queryParams.position" placeholder="全部" clearable>
                            <el-option label="头部导航" value="header" />
                            <el-option label="底部导航" value="footer" />
                        </el-select>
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
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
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
                    <el-button v-perms="['cms.nav/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增导航
                    </el-button>
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="搜索" placement="top">
                        <el-button circle @click="showSearch = !showSearch">
                            <icon name="el-icon-Search" />
                        </el-button>
                    </el-tooltip>
                </div>
            </div>
            <el-table
                class="user-sub-table"
                v-loading="loading"
                :data="lists"
                row-key="id"
                :tree-props="{ children: 'children' }"
                default-expand-all
            >
                <el-table-column label="名称" min-width="180" prop="name" show-overflow-tooltip />
                <el-table-column label="位置" width="100" prop="position_desc" />
                <el-table-column label="类型" width="90" prop="type_desc" />
                <el-table-column label="链接地址" min-width="220" prop="url" show-overflow-tooltip>
                    <template #default="{ row }">{{ row.url || '-' }}</template>
                </el-table-column>
                <el-table-column label="打开方式" width="100">
                    <template #default="{ row }">
                        {{ row.target === '_blank' ? '新窗口' : '当前窗口' }}
                    </template>
                </el-table-column>
                <el-table-column label="排序" width="120" align="center">
                    <template #default="{ row }">
                        <el-input-number
                            v-model="row.sort"
                            :min="0"
                            :max="9999"
                            :controls="false"
                            size="small"
                            @change="handleSortChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="状态" width="90">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="150" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.nav/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['cms.nav/delete']"
                            type="danger"
                            link
                            @click="handleDelete(row)"
                        >
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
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
<script lang="ts" setup name="cmsNavLists">
import { apiCmsNavDelete, apiCmsNavLists, apiCmsNavStat, apiCmsNavUpdate } from '@/api/cms/nav'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

const statCards = [
    { key: 'total', label: '导航总数' },
    { key: 'show', label: '显示中' }
] as const
const stat = reactive<Record<string, number>>({})

const showSearch = ref(true)
const showEdit = ref(false)
const loading = ref(false)
const lists = ref<any[]>([])
const flatRows = ref<any[]>([])
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const statusOptions = ref<{ value: number; label: string; color: string }[]>([
    { value: 1, label: '显示', color: 'success' },
    { value: 0, label: '隐藏', color: 'info' }
])

const queryParams = reactive({
    name: '',
    position: '' as string,
    status: '' as string | number
})

const tagType = (color: string): 'success' | 'info' | 'primary' | 'warning' | 'danger' =>
    color === 'error' ? 'danger' : ((color || 'info') as 'success' | 'info' | 'primary' | 'warning' | 'danger')

const positionOrder = (position: string) => (position === 'header' ? 0 : 1)
const bySort = (a: any, b: any) =>
    Number(a.sort || 0) - Number(b.sort || 0) || Number(a.id) - Number(b.id)

const buildTree = (rows: any[]) => {
    const parents = rows
        .filter((row) => Number(row.pid) === 0)
        .sort(
            (a, b) =>
                positionOrder(a.position) - positionOrder(b.position) || bySort(a, b)
        )
    return parents.map((parent) => ({
        ...parent,
        children: rows
            .filter((row) => Number(row.pid) === Number(parent.id))
            .sort(bySort)
    }))
}

const getLists = async () => {
    loading.value = true
    try {
        const res: any = await apiCmsNavLists(queryParams)
        flatRows.value = res?.lists || []
        lists.value = buildTree(flatRows.value)
    } finally {
        loading.value = false
    }
}

const getStat = async () => {
    Object.assign(stat, await apiCmsNavStat())
}

const refreshPage = () => {
    getLists()
    getStat()
}

const resetPage = () => {
    getLists()
}

const resetParams = () => {
    queryParams.name = ''
    queryParams.position = ''
    queryParams.status = ''
    getLists()
}

const handleSortChange = async (row: any) => {
    await apiCmsNavUpdate({
        id: row.id,
        update_field: 'sort',
        update_value: row.sort ?? 0
    })
    feedback.msgSuccess('排序已更新')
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

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除导航「${row.name}」？分组下的链接会一并删除。`)
    await apiCmsNavDelete({ id: row.id })
    refreshPage()
}

onActivated(() => {
    refreshPage()
})

refreshPage()
</script>
