<template>
    <div>
        <el-card class="!border-none mb-4" shadow="never">
            <div class="flex flex-wrap">
                <div class="w-1/3" v-for="item in statCards" :key="item.key">
                    <div class="leading-10">{{ item.label }}</div>
                    <div class="text-6xl">{{ stat[item.key] ?? 0 }}</div>
                </div>
            </div>
            <div class="mt-3 text-sm text-tx-secondary">
                开启后，文章正文第一次出现该标签关键词时会自动变成内链，链到同标签的内容列表；每个关键词每篇文章只链一次，已有链接和代码块不会改写。
            </div>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true">
                    <el-form-item class="user-sub-search-item" label="标签名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入标签名称"
                            clearable
                            @keyup.enter="getLists"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="内联状态">
                        <el-select v-model="queryParams.is_inline" placeholder="全部" clearable>
                            <el-option label="已开启" :value="1" />
                            <el-option label="未开启" :value="0" />
                        </el-select>
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="getLists">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </div>
            </div>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="flex items-center flex-nowrap shrink-0">
                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="getLists"><icon name="el-icon-RefreshRight" /></el-button>
                    </el-tooltip>
                </div>
                <span class="text-sm text-tx-secondary">
                    标签名称就是正文里要匹配的关键词，建议用 2 个字以上的具体词
                </span>
            </div>

            <el-table class="user-sub-table" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="标签" min-width="180" prop="name" show-overflow-tooltip>
                    <template #default="{ row }">
                        <span class="font-medium">{{ row.name }}</span>
                    </template>
                </el-table-column>
                <el-table-column label="文章状态" width="120" align="center">
                    <template #default="{ row }">
                        <el-tag :type="row.status === 1 ? 'success' : 'info'" size="small">
                            {{ row.status === 1 ? '显示中' : '已隐藏' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="自动内联" width="140" align="center">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_inline"
                            :active-value="1"
                            :inactive-value="0"
                            @change="handleInlineChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="说明" min-width="260">
                    <template #default="{ row }">
                        <span class="text-tx-secondary">
                            {{
                                row.is_inline === 1
                                    ? `正文出现「${row.name}」时自动链接到标签列表`
                                    : '不参与正文关键词替换'
                            }}
                        </span>
                    </template>
                </el-table-column>
            </el-table>
            <div class="mt-4">
                <pagination :pager="pager" @change="getLists" />
            </div>
        </el-card>
    </div>
</template>

<script lang="ts" setup name="cmsInlineLists">
import { apiCmsTagLists, apiCmsTagStat, apiCmsTagUpdate } from '@/api/cms/tag'
import { usePaging } from '@/hooks/usePaging'

const statCards = [
    { key: 'total', label: '标签总数' },
    { key: 'inline', label: '已开启内联' },
    { key: 'off', label: '未开启' }
] as const
const stat = reactive<Record<string, number>>({})

const queryParams = reactive({
    name: '',
    is_inline: '' as string | number
})

const { pager, getLists, resetParams } = usePaging({
    fetchFun: apiCmsTagLists,
    params: queryParams
})

const refreshStat = async () => {
    const data = await apiCmsTagStat()
    stat.total = Number(data?.total || 0)
    stat.inline = Number(data?.inline || 0)
    stat.off = stat.total - stat.inline
}

const refreshPage = async () => {
    await getLists()
    refreshStat()
}

const handleInlineChange = async (row: any) => {
    try {
        await apiCmsTagUpdate({
            id: row.id,
            update_field: 'is_inline',
            update_value: row.is_inline
        })
        refreshStat()
    } catch {
        row.is_inline = row.is_inline === 1 ? 0 : 1
    }
}

onActivated(() => {
    refreshPage()
})

refreshPage()
</script>
