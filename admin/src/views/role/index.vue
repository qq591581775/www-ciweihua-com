<template>
    <div>
        <el-card v-show="showSearch" class="!border-none mb-3" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input v-model="queryParams.id" placeholder="请输入ID" clearable @keyup.enter="applyFilter" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="名称">
                        <el-input v-model="queryParams.name" placeholder="请输入名称" clearable @keyup.enter="applyFilter" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option label="启用" :value="1" />
                            <el-option label="禁用" :value="0" />
                        </el-select>
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="创建时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item date-shortcut-item" label="快捷时间">
                        <date-radio v-model="shortcutIndex" @change="handleDateShortcut" />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="applyFilter">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </div>
            </div>
        </el-card>
        <el-card class="!border-none mb-3" shadow="never" :class="{ 'table-fullscreen': appStore.mainFullscreen }">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['role/add']" type="primary" @click="handleAdd">新增</el-button>
                    <el-button @click="handleExpand">展开/折叠</el-button>
                </div>
                <list-toolbar
                    v-model:show-search="showSearch"
                    v-model:density="tableSize"
                    :column-options="visibleColumnOptions"
                    :export-fetch-fun="apiRoleLists"
                    :export-params="queryParams"
                    :export-page-size="pager.size"
                    v-model:quick-keyword="quickKeyword"
                    quick-placeholder="名称/备注"
                    @quick-search="handleQuickSearch"
                    @refresh="getLists"
                />
            </div>
            <el-table
                ref="tableRef"
                class="user-sub-table"
                :size="tableSize"
                v-loading="pager.loading"
                :data="pager.lists"
                row-key="id"
                :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
            >
                <el-table-column v-if="isColVisible('id')" label="ID" width="80" fixed="left" prop="id" />
                <el-table-column
                    v-if="isColVisible('name')"
                    label="名称"
                    min-width="160"
                    prop="name"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('desc')"
                    label="备注"
                    min-width="200"
                    prop="desc"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.desc || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('num')" label="管理员人数" width="110" prop="num" />
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            :loading="statusLoading === row.id"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('create_time')"
                    label="创建时间"
                    min-width="180"
                    prop="create_time"
                />
                <el-table-column label="操作" width="230" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['role/edit']" type="primary" link @click="handleEdit(row)">
                            编辑
                        </el-button>
                        <el-button v-perms="['role/edit']" type="primary" link @click="handleAuth(row)">
                            分配权限
                        </el-button>
                        <el-button v-perms="['role/delete']" type="danger" link @click="handleDelete(row.id)">
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>
        <edit-popup v-if="showEdit" ref="editRef" @success="getLists" @close="showEdit = false" />
        <auth-popup v-if="showAuth" ref="authRef" @success="getLists" @close="showAuth = false" />
    </div>
</template>
<script lang="ts" setup name="role">
import { useTablePreference } from '@/hooks/useTablePreference'
import {
    apiRoleEdit,
    apiRoleDelete,
    apiRoleLists
} from '@/api/admin/role'
import { useDateShortcut } from '@/hooks/useDateShortcut'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

import {
    ROLE_COLUMN_STORE_KEY as COLUMN_STORE_KEY,
    ROLE_SIZE_STORE_KEY as SIZE_STORE_KEY
} from '@/config/storageKeys'
import { useDefaultShowSearch } from '@/utils/cookie'
import useAppStore from '@/stores/modules/app'
import AuthPopup from './auth.vue'
import EditPopup from './edit.vue'

type TreeTableRef = { toggleRowExpansion: (row: any, expanded?: boolean) => void }

// 表格区域全屏状态（list-toolbar 全屏按钮切换，作用于本页表格卡片）
const appStore = useAppStore()

const tableRef = shallowRef<TreeTableRef>()
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const authRef = shallowRef<InstanceType<typeof AuthPopup>>()
let isExpand = false
const showEdit = ref(false)
const showAuth = ref(false)
const showSearch = ref(useDefaultShowSearch().value)
watch(useDefaultShowSearch(), (val) => {
    showSearch.value = val
})

// 快捷搜索：高级搜索隐藏时显示，回车把词写入 keyword 一并匹配名称/备注
const quickKeyword = ref('')
const handleQuickSearch = () => {
    queryParams.keyword = quickKeyword.value.trim()
    applyFilter()
}

// 状态开关 loading 行
const statusLoading = ref<number | null>(null)
const handleStatusChange = async (row: any) => {
    statusLoading.value = row.id
    try {
        await apiRoleEdit({ id: row.id, name: row.name, desc: row.desc ?? '', pid: row.pid ?? 0, status: row.status })
        feedback.msgSuccess(row.status === 1 ? '启用成功' : '禁用成功')
        getLists()
    } catch {
        getLists()
    } finally {
        statusLoading.value = null
    }
}

const { tableSize, columnOptions } = useTablePreference(
    COLUMN_STORE_KEY,
    SIZE_STORE_KEY,
    [
    { key: 'id', label: 'ID', visible: true },
    { key: 'name', label: '名称', visible: true },
    { key: 'desc', label: '备注', visible: true },
    { key: 'num', label: '管理员人数', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'create_time', label: '创建时间', visible: true }
    ]
)
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false
const visibleColumnOptions = computed(() => columnOptions.value.filter((col) => col.key !== 'id'))




// 整表一次取回再转成树：本页有筛选、没有分页，也不做表头排序
const queryParams = reactive({
    id: '',
    name: '',
    desc: '',
    keyword: '',
    status: '' as string | number,
    create_time_start: '',
    create_time_end: ''
})

const { pager, getLists, resetParams } = usePaging({
    fetchFun: apiRoleLists,
    params: queryParams
})

// 命中的子项埋在父级下，折叠着的树看着像没查到，所以筛完自动全部展开
const applyFilter = async () => {
    await getLists()
    await nextTick()
    isExpand = true
    toggleExpand(pager.lists, true)
}

// 快捷时间：作用于创建时间，树表筛选后自动展开命中节点
const { shortcutIndex, handleDateShortcut } = useDateShortcut(queryParams, () => applyFilter())

const handleAdd = async () => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('add')
}

const handleEdit = async (data: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('edit')
    editRef.value?.setFormData(data)
}

const handleAuth = async (data: any) => {
    showAuth.value = true
    await nextTick()
    authRef.value?.open()
    authRef.value?.setFormData(data)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('删除后该角色下的管理员会失去对应权限，确定删除？')
    await apiRoleDelete({ id })
    getLists()
}

const handleExpand = () => {
    isExpand = !isExpand
    toggleExpand(pager.lists, isExpand)
}

const toggleExpand = (children: any[], unfold = true) => {
    for (const key in children) {
        tableRef.value?.toggleRowExpansion(children[key], unfold)
        if (children[key].children) {
            toggleExpand(children[key].children!, unfold)
        }
    }
}

// 组件在 keep-alive 内：首次挂载也会触发 onActivated，所以只在这里加载，避免 setup 兜底造成重复请求
onActivated(() => {
    getLists()
})
</script>
