<!-- 管理 > 操作日志 -->
<template>
    <div>
        <el-card v-show="showSearch" class="!border-none mb-3" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input v-model="queryParams.id" placeholder="请输入ID" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="操作">
                        <el-input
                            v-model="queryParams.action"
                            placeholder="请输入操作名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="访问链接">
                        <el-input
                            v-model="queryParams.url"
                            placeholder="请输入访问链接"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="IP">
                        <el-input v-model="queryParams.ip" placeholder="请输入IP" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="管理员">
                        <el-input
                            v-model="queryParams.admin_keyword"
                            placeholder="管理员ID/昵称/用户名/手机号"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="操作时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item date-shortcut-item" label="快捷时间">
                        <date-radio v-model="shortcutIndex" @change="handleDateShortcut" />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                    <a class="user-sub-search-toggle" href="#" @click.prevent="searchExpanded = !searchExpanded">
                        {{ searchExpanded ? '收起' : '展开' }}
                        <icon :name="searchExpanded ? 'el-icon-ArrowUp' : 'el-icon-ArrowDown'" :size="12" />
                    </a>
                </div>
            </div>
        </el-card>
        <el-card class="!border-none" shadow="never" :class="{ 'table-fullscreen': appStore.mainFullscreen }">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>

                    <el-button v-perms="['log/clear']" type="danger" plain @click="handleClear">
                        清空日志
                    </el-button>
                </div>
                <list-toolbar
                    v-model:show-search="showSearch"
                    v-model:density="tableSize"
                    :column-options="columnOptions"
                    :export-fetch-fun="apiLogLists"
                    :export-params="queryParams"
                    :export-page-size="pager.size"
                    v-model:quick-keyword="quickKeyword"
                    quick-placeholder="操作/访问链接/IP"
                    @quick-search="handleQuickSearch"
                    @refresh="getLists"
                />
            </div>
            <el-table
                class="user-sub-table"
                :size="tableSize"
                v-loading="pager.loading"
                :data="pager.lists"
                @sort-change="handleSortChange"
            >
                <el-table-column v-if="isColVisible('id')" label="ID" width="80" fixed="left" prop="id" sortable="custom" />
                <!-- 管理员双行：昵称 + 用户名（登录设备页同款摆法） -->
                <el-table-column v-if="isColVisible('admin')" label="管理员" min-width="140" prop="admin_name">
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">{{ row.admin_name || '-' }}</div>
                            <div>{{ row.admin_username || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('terminal')"
                    label="客户端"
                    prop="terminal"
                    min-width="120"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">
                        {{ row.terminal_desc || row.terminal || '-' }}
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('action')"
                    label="操作"
                    prop="action"
                    min-width="160"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('url')"
                    label="访问链接"
                    prop="url"
                    min-width="240"
                    show-overflow-tooltip
                />
                <!-- IP 与操作时间合成一栏，只有时间可排序 -->
                <el-table-column
                    v-if="isColVisible('ip_time')"
                    label="IP / 操作时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #header>
                        <span>IP</span>
                        <span> / </span>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('create_time')"
                            @click.stop="toggleFieldSort('create_time')"
                        >
                            操作时间
                        </span>
                    </template>
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">IP：{{ row.ip || '-' }}</div>
                            <div>操作时间：{{ row.create_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="130" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['log/detail']" type="primary" link @click="handleDetail(row)">
                            详情
                        </el-button>
                        <el-button v-perms="['log/delete']" type="danger" link @click="handleDelete(row.id)">
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>

        <detail-drawer ref="detailRef" />
    </div>
</template>
<script lang="ts" setup name="adminLog">
import { useTablePreference } from '@/hooks/useTablePreference'
import { LOG_COLUMN_STORE_KEY as COLUMN_STORE_KEY, LOG_SIZE_STORE_KEY as SIZE_STORE_KEY } from '@/config/storageKeys'
import { apiLogClear, apiLogDelete, apiLogLists } from '@/api/admin/log'
import { useDateShortcut } from '@/hooks/useDateShortcut'
import { usePaging } from '@/hooks/usePaging'
import { useDefaultShowSearch } from '@/utils/cookie'
import useAppStore from '@/stores/modules/app'
import feedback from '@/utils/feedback'
import DetailDrawer from './detail.vue'

// 表格区域全屏状态（list-toolbar 全屏按钮切换，作用于本页表格卡片）
const appStore = useAppStore()

const showSearch = ref(useDefaultShowSearch().value)
watch(useDefaultShowSearch(), (val) => {
    showSearch.value = val
})
const searchExpanded = ref(false)
const detailRef = shallowRef<InstanceType<typeof DetailDrawer>>()
const { tableSize, columnOptions } = useTablePreference(
    COLUMN_STORE_KEY,
    SIZE_STORE_KEY,
    [
    { key: 'id', label: 'ID', visible: true },
    { key: 'admin', label: '管理员', visible: true },
    { key: 'terminal', label: '客户端', visible: true },
    { key: 'action', label: '操作', visible: true },
    { key: 'url', label: '访问链接', visible: true },
    { key: 'ip_time', label: 'IP / 操作时间', visible: true }
    ]
)
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false




const queryParams = reactive({
    id: '',
    action: '',
    url: '',
    ip: '',
    admin_keyword: '',
    keyword: '',
    create_time_start: '',
    create_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

// 快捷搜索：高级搜索隐藏时显示，回车把词写入 keyword 一并匹配操作/访问链接/IP
const quickKeyword = ref('')
const handleQuickSearch = () => {
    queryParams.keyword = quickKeyword.value.trim()
    resetPage()
}

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiLogLists,
    params: queryParams
})

// 快捷时间：作用于操作时间，选中/取消后按第一页重新查询
const { shortcutIndex, handleDateShortcut } = useDateShortcut(queryParams, () => resetPage())

const handleDetail = (row: any) => {
    detailRef.value?.open(row.id)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('确定删除这条操作日志吗？')
    await apiLogDelete({ id })
    getLists()
}

const handleClear = async () => {
    await feedback.confirm('清空后不可恢复，确定清空全部操作日志吗？')
    await apiLogClear()
    resetPage()
}

const handleSortChange = ({ prop, order }: { prop: string | null; order: string | null }) => {
    const sortField = order ? (prop as string) : 'id'
    const sortOrder = order === 'ascending' ? 'asc' : 'desc'
    if (queryParams.sort_field === sortField && queryParams.sort_order === sortOrder) return
    queryParams.sort_field = sortField
    queryParams.sort_order = sortOrder
    resetPage()
}

const sortClass = (field: string) => {
    if (queryParams.sort_field !== field) return ''
    return queryParams.sort_order === 'asc' ? 'is-asc' : 'is-desc'
}

// 复合表头里的可排序字段：同字段点次序 desc→asc→取消
const toggleFieldSort = (field: string) => {
    if (queryParams.sort_field !== field) {
        handleSortChange({ prop: field, order: 'descending' })
        return
    }
    if (queryParams.sort_order === 'desc') {
        handleSortChange({ prop: field, order: 'ascending' })
        return
    }
    handleSortChange({ prop: field, order: null })
}

// 组件在 keep-alive 内：首次挂载也会触发 onActivated，所以只在这里加载，避免 setup 兜底造成重复请求
onActivated(() => {
    getLists()
})
</script>
