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
                    <el-form-item class="user-sub-search-item" label="场景名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入场景名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="场景标识">
                        <el-input
                            v-model="queryParams.scene"
                            placeholder="请输入场景标识"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="状态">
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
                    <el-button v-perms="['sys.notice/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增通知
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
                <el-table-column label="ID" width="70" prop="id" />
                <el-table-column label="场景名称" min-width="150" prop="name" show-overflow-tooltip />
                <el-table-column label="场景标识" width="140" prop="scene" />
                <el-table-column label="发送方式" min-width="180">
                    <template #default="{ row }">
                        <el-tag
                            v-for="item in channelTags(row.channels)"
                            :key="item"
                            class="mr-1"
                            size="small"
                        >
                            {{ item }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="接收人" min-width="160" prop="receivers" show-overflow-tooltip />
                <el-table-column label="状态" width="90" align="center">
                    <template #default="{ row }">
                        <el-tag :type="row.status ? 'success' : 'info'" size="small">
                            {{ row.status ? '启用' : '停用' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="180" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['sys.notice/edit']" type="primary" link @click="handleEdit(row)">
                            编辑
                        </el-button>
                        <el-button v-perms="['sys.notice/sendTest']" type="primary" link @click="handleSendTest(row)">
                            发送测试
                        </el-button>
                        <el-button v-perms="['sys.notice/delete']" type="danger" link @click="handleDelete(row)">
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
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="sysNoticeLists">
import {
    apiSysNoticeDelete,
    apiSysNoticeLists,
    apiSysNoticeSendTest
} from '@/api/sys/notice'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

const CHANNEL_LABEL: Record<string, string> = {
    site: '站内',
    mail: '邮件',
    sms: '短信',
    dingtalk: '钉钉'
}

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(true)

const statusOptions = [
    { value: 1, label: '启用' },
    { value: 0, label: '停用' }
]

const queryParams = reactive({
    name: '',
    scene: '',
    status: '' as string | number
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiSysNoticeLists,
    params: queryParams
})

const channelTags = (channels = '') => {
    return String(channels)
        .split(',')
        .filter(Boolean)
        .map((item) => CHANNEL_LABEL[item] || item)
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

const handleSendTest = async (row: any) => {
    await feedback.confirm(`确定向「${row.name}」配置的接收人发送一条测试通知？`)
    await apiSysNoticeSendTest({ id: row.id })
    feedback.msgSuccess('已提交发送')
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除通知场景「${row.name}」？`)
    await apiSysNoticeDelete({ id: [row.id] })
    getLists()
}

getLists()

onActivated(() => {
    getLists()
})
</script>
