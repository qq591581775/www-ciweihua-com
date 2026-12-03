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
                    <el-form-item class="user-sub-search-item" label="广告标题">
                        <el-input
                            v-model="queryParams.title"
                            placeholder="请输入广告标题"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="广告位">
                        <el-select v-model="queryParams.position_id" placeholder="全部" clearable>
                            <el-option
                                v-for="item in positionOptions"
                                :key="item.id"
                                :label="item.name"
                                :value="item.id"
                            />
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
                    <el-button v-perms="['cms.ad/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增广告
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
                <el-table-column label="广告标题" min-width="160" prop="title" show-overflow-tooltip />
                <el-table-column label="广告位" min-width="120">
                    <template #default="{ row }">{{ row.position?.name || '-' }}</template>
                </el-table-column>
                <el-table-column label="图片" width="100" align="center">
                    <template #default="{ row }">
                        <el-image
                            v-if="row.image"
                            :src="getImageUrl(row.image)"
                            :preview-src-list="[getImageUrl(row.image)]"
                            fit="cover"
                            class="w-[60px] h-[40px] rounded"
                        />
                        <span v-else class="text-tx-placeholder">-</span>
                    </template>
                </el-table-column>
                <el-table-column label="跳转链接" min-width="180" prop="link_url" show-overflow-tooltip>
                    <template #default="{ row }">{{ row.link_url || '-' }}</template>
                </el-table-column>
                <el-table-column label="投放时间" min-width="200">
                    <template #default="{ row }">
                        <div v-if="row.start_time || row.end_time">
                            <div>{{ row.start_time || '不限' }}</div>
                            <div>至 {{ row.end_time || '不限' }}</div>
                        </div>
                        <span v-else>永久</span>
                    </template>
                </el-table-column>
                <el-table-column label="排序" width="80" prop="sort" align="center" />
                <el-table-column label="状态" width="90">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.ad/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['cms.ad/delete']"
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
            :position-options="positionOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="cmsAdLists">
import { apiCmsAdDelete, apiCmsAdLists, apiCmsAdStat } from '@/api/cms/ad'
import { apiCmsAdPositionAll } from '@/api/cms/adPosition'
import useAppStore from '@/stores/modules/app'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

const statCards = [
    { key: 'total', label: '广告总数' },
    { key: 'show', label: '显示中' }
] as const
const stat = reactive<Record<string, number>>({})
const { getImageUrl } = useAppStore()

const showSearch = ref(true)
const showEdit = ref(false)
const loading = ref(false)
const lists = ref<any[]>([])
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const positionOptions = ref<any[]>([])
const statusOptions = ref<{ value: number; label: string; color: string }[]>([
    { value: 1, label: '显示', color: 'success' },
    { value: 0, label: '隐藏', color: 'info' }
])

const queryParams = reactive({
    title: '',
    position_id: '' as string | number,
    status: '' as string | number
})

const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')

const getLists = async () => {
    loading.value = true
    try {
        const res: any = await apiCmsAdLists(queryParams)
        lists.value = res?.lists || res || []
    } finally {
        loading.value = false
    }
}

const getStat = async () => {
    Object.assign(stat, await apiCmsAdStat())
}

const getPositions = async () => {
    positionOptions.value = (await apiCmsAdPositionAll()) || []
}

const refreshPage = () => {
    getLists()
    getStat()
    getPositions()
}

const resetParams = () => {
    queryParams.title = ''
    queryParams.position_id = ''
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
    refreshPage()
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除广告「${row.title}」？`)
    await apiCmsAdDelete({ id: row.id })
    refreshPage()
}

onActivated(() => {
    refreshPage()
})

refreshPage()
</script>
