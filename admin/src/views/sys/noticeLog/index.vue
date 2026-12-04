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
                    <el-form-item class="user-sub-search-item" label="场景标识">
                        <el-input
                            v-model="queryParams.scene"
                            placeholder="请输入场景标识"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="发送方式">
                        <el-select v-model="queryParams.channel" placeholder="全部" clearable>
                            <el-option
                                v-for="item in channelOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="接收人">
                        <el-input
                            v-model="queryParams.receiver"
                            placeholder="邮箱 / 手机号"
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
                <div class="text-tx-secondary">每次投递都会留一条记录，站内通知即在此查看。</div>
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
                <el-table-column label="场景" width="150" prop="scene" show-overflow-tooltip />
                <el-table-column label="方式" width="90" align="center">
                    <template #default="{ row }">
                        <el-tag size="small" :type="channelType(row.channel)">
                            {{ row.channel_desc }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="接收人" width="180" prop="receiver" show-overflow-tooltip>
                    <template #default="{ row }">{{ row.receiver || '—' }}</template>
                </el-table-column>
                <el-table-column label="标题" min-width="150" prop="title" show-overflow-tooltip />
                <el-table-column label="内容" min-width="240" prop="content" show-overflow-tooltip />
                <el-table-column label="状态" width="90" align="center">
                    <template #default="{ row }">
                        <el-tag size="small" :type="row.status === 1 ? 'success' : row.status === 2 ? 'danger' : 'info'">
                            {{ row.status_desc }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="时间" width="170" prop="create_time" />
            </el-table>
            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>
    </div>
</template>
<script lang="ts" setup name="sysNoticeLogLists">
import { apiSysNoticeLogLists } from '@/api/sys/noticeLog'
import { usePaging } from '@/hooks/usePaging'

const showSearch = ref(true)
const searchExpanded = ref(true)

const channelOptions = [
    { value: 'site', label: '站内' },
    { value: 'mail', label: '邮件' },
    { value: 'sms', label: '短信' },
    { value: 'dingtalk', label: '钉钉' }
]
const statusOptions = [
    { value: 1, label: '成功' },
    { value: 2, label: '失败' },
    { value: 0, label: '待发送' }
]

const queryParams = reactive({
    scene: '',
    channel: '' as string | number,
    receiver: '',
    status: '' as string | number
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiSysNoticeLogLists,
    params: queryParams
})

const channelType = (channel: string) => {
    return channel === 'site' ? 'info' : channel === 'mail' ? 'warning' : 'success'
}

getLists()

onActivated(() => {
    getLists()
})
</script>
