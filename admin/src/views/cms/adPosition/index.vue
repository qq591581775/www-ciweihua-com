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
                    <el-form-item class="user-sub-search-item" label="广告位名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入广告位名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="标识">
                        <el-input
                            v-model="queryParams.code"
                            placeholder="请输入广告位标识"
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
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['cms.adPosition/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增广告位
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
            <el-table class="user-sub-table" v-loading="loading" :data="lists">
                <el-table-column label="ID" width="80" prop="id" />
                <el-table-column label="广告位名称" min-width="160" prop="name" show-overflow-tooltip />
                <el-table-column label="标识" min-width="140" prop="code" show-overflow-tooltip />
                <el-table-column label="建议尺寸" width="140" align="center">
                    <template #default="{ row }">{{ row.width }} × {{ row.height }}</template>
                </el-table-column>
                <el-table-column label="排序" width="80" prop="sort" align="center" />
                <el-table-column label="状态" width="90">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="创建时间" min-width="160" prop="create_time" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.adPosition/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['cms.adPosition/delete']"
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
<script lang="ts" setup name="cmsAdPositionLists">
import {
    apiCmsAdPositionAdd,
    apiCmsAdPositionDelete,
    apiCmsAdPositionEdit,
    apiCmsAdPositionLists
} from '@/api/cms/adPosition'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

const showSearch = ref(true)
const showEdit = ref(false)
const loading = ref(false)
const lists = ref<any[]>([])
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const statusOptions = ref<{ value: number; label: string; color: string }[]>([
    { value: 1, label: '显示', color: 'success' },
    { value: 0, label: '隐藏', color: 'info' }
])

const queryParams = reactive({
    name: '',
    code: '',
    status: '' as string | number
})

const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')

const getLists = async () => {
    loading.value = true
    try {
        const res: any = await apiCmsAdPositionLists(queryParams)
        lists.value = res?.lists || res || []
    } finally {
        loading.value = false
    }
}

const resetParams = () => {
    queryParams.name = ''
    queryParams.code = ''
    queryParams.status = ''
    getLists()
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
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除广告位「${row.name}」？`)
    await apiCmsAdPositionDelete({ id: row.id })
    getLists()
}

onActivated(() => {
    getLists()
})

getLists()
</script>
