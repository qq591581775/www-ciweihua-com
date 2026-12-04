<template>
    <div>
        <el-card v-show="showSearch" class="!border-none mb-4" shadow="never">
            <div class="user-sub-search">
                <el-form
                    class="mb-[-16px] user-sub-search-fields"
                    :model="queryParams"
                    :inline="true"
                    label-width="100px"
                >
                    <el-form-item class="user-sub-search-item" label="上级">
                        <el-tree-select
                            v-model="queryParams.pid"
                            :data="treeOptions"
                            node-key="id"
                            :props="{ label: 'name', children: 'children' }"
                            check-strictly
                            clearable
                            placeholder="全部"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="行政区划代码">
                        <el-input
                            v-model="queryParams.code"
                            placeholder="请输入代码"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="层级">
                        <el-select v-model="queryParams.level" placeholder="全部" clearable>
                            <el-option
                                v-for="item in levelOptions"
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
                <div class="flex items-center flex-nowrap shrink-0">
                    <el-button v-perms="['sys.city/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增行政区
                    </el-button>
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="搜索" placement="top">
                        <el-button circle @click="showSearch = !showSearch">
                            <icon name="el-icon-Search" />
                        </el-button>
                    </el-tooltip>
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="getLists">
                            <icon name="el-icon-RefreshRight" />
                        </el-button>
                    </el-tooltip>
                </div>
            </div>
            <el-table v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="ID" width="80" prop="id" />
                <el-table-column label="名称" min-width="160" prop="name" show-overflow-tooltip />
                <el-table-column label="行政区划代码" width="140" prop="code" />
                <el-table-column label="层级" width="90" align="center">
                    <template #default="{ row }">{{ row.level_desc }}</template>
                </el-table-column>
                <el-table-column label="热门" width="80" align="center">
                    <template #default="{ row }">
                        <el-tag v-if="row.is_hot" type="success" size="small">是</el-tag>
                        <span v-else class="text-tx-secondary">否</span>
                    </template>
                </el-table-column>
                <el-table-column label="排序" width="90" prop="sort" align="center" />
                <el-table-column label="状态" width="90" align="center">
                    <template #default="{ row }">
                        <el-tag :type="row.status ? 'success' : 'info'" size="small">
                            {{ row.status ? '显示' : '隐藏' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="140" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['sys.city/edit']" type="primary" link @click="handleEdit(row)">
                            编辑
                        </el-button>
                        <el-button v-perms="['sys.city/delete']" type="danger" link @click="handleDelete(row)">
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
            :tree-options="treeOptions"
            :level-options="levelOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="sysCityLists">
import {
    apiSysCityDelete,
    apiSysCityLists,
    apiSysCityTree
} from '@/api/sys/city'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(true)

const levelOptions = [
    { value: 1, label: '省' },
    { value: 2, label: '市' },
    { value: 3, label: '区县' },
    { value: 4, label: '街道' }
]
const treeOptions = ref<any[]>([])

const queryParams = reactive({
    pid: '' as string | number,
    name: '',
    code: '',
    level: '' as string | number
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiSysCityLists,
    params: queryParams
})

const getTree = async () => {
    treeOptions.value = (await apiSysCityTree()) || []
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
    getLists()
    getTree()
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除行政区「${row.name}」？`)
    await apiSysCityDelete({ id: [row.id] })
    getLists()
    getTree()
}

getTree()
getLists()

onActivated(() => {
    getTree()
    getLists()
})
</script>
