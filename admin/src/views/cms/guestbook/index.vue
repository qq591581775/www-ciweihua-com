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
                    <el-form-item class="user-sub-search-item" label="留言人">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入留言人"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="联系方式">
                        <el-input
                            v-model="queryParams.contact"
                            placeholder="请输入联系方式"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option label="待回复" :value="0" />
                            <el-option label="已回复" :value="1" />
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
                <el-table-column label="留言人" width="120" prop="name" />
                <el-table-column label="联系方式" width="160" prop="contact" show-overflow-tooltip />
                <el-table-column label="留言内容" min-width="240" prop="content" show-overflow-tooltip />
                <el-table-column label="回复内容" min-width="240" prop="reply" show-overflow-tooltip>
                    <template #default="{ row }">
                        <span v-if="row.reply">{{ row.reply }}</span>
                        <span v-else class="text-tx-placeholder">未回复</span>
                    </template>
                </el-table-column>
                <el-table-column label="回复时间" min-width="160" prop="reply_time">
                    <template #default="{ row }">{{ row.reply_time || '-' }}</template>
                </el-table-column>
                <el-table-column label="状态" width="100">
                    <template #default="{ row }">
                        <el-tag :type="row.status === 1 ? 'success' : 'warning'" size="small">
                            {{ row.status === 1 ? '已回复' : '待回复' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="创建时间" min-width="160" prop="create_time" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.guestbook/reply']"
                            type="primary"
                            link
                            @click="handleReply(row)"
                        >
                            {{ row.status === 1 ? '重新回复' : '回复' }}
                        </el-button>
                        <el-button
                            v-perms="['cms.guestbook/delete']"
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
        <reply-popup
            v-if="showReply"
            ref="replyRef"
            @success="handleReplySuccess"
            @close="showReply = false"
        />
    </div>
</template>
<script lang="ts" setup name="cmsGuestbookLists">
import { apiCmsGuestbookDelete, apiCmsGuestbookLists, apiCmsGuestbookStat } from '@/api/cms/guestbook'
import feedback from '@/utils/feedback'
import ReplyPopup from './reply.vue'

const statCards = [
    { key: 'total', label: '留言总数' },
    { key: 'pending', label: '待回复' },
    { key: 'replied', label: '已回复' }
] as const
const stat = reactive<Record<string, number>>({})

const showSearch = ref(true)
const showReply = ref(false)
const loading = ref(false)
const lists = ref<any[]>([])
const replyRef = shallowRef<InstanceType<typeof ReplyPopup>>()

const queryParams = reactive({
    name: '',
    contact: '',
    status: '' as string | number
})

const getLists = async () => {
    loading.value = true
    try {
        const res: any = await apiCmsGuestbookLists(queryParams)
        lists.value = res?.lists || res || []
    } finally {
        loading.value = false
    }
}

const getStat = async () => {
    Object.assign(stat, await apiCmsGuestbookStat())
}

const refreshPage = () => {
    getLists()
    getStat()
}

const resetParams = () => {
    queryParams.name = ''
    queryParams.contact = ''
    queryParams.status = ''
    getLists()
}

const handleReply = async (row: any) => {
    showReply.value = true
    await nextTick()
    replyRef.value?.open(row)
}

const handleReplySuccess = () => {
    showReply.value = false
    refreshPage()
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除这条留言？`)
    await apiCmsGuestbookDelete({ id: row.id })
    refreshPage()
}

onActivated(() => {
    refreshPage()
})

refreshPage()
</script>
