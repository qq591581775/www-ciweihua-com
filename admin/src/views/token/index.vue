<template>
    <div>
        <el-card v-show="showSearch" class="!border-none mb-3" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input v-model="queryParams.id" placeholder="请输入ID" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="管理员">
                        <el-input
                            v-model="queryParams.admin_name"
                            placeholder="管理员ID/昵称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="令牌">
                        <el-input v-model="queryParams.token" placeholder="请输入令牌" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="终端">
                        <el-select v-model="queryParams.terminal" clearable placeholder="全部">
                            <el-option v-for="item in terminalOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="状态">
                        <el-select v-model="queryParams.is_valid" clearable placeholder="全部">
                            <el-option v-for="item in statusOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="最近活跃">
                        <daterange-picker
                            v-model:startTime="queryParams.update_time_start"
                            v-model:endTime="queryParams.update_time_end"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="过期时间">
                        <daterange-picker
                            v-model:startTime="queryParams.expire_time_start"
                            v-model:endTime="queryParams.expire_time_end"
                        />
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

                </div>
                <list-toolbar
                    v-model:show-search="showSearch"
                    v-model:density="tableSize"
                    :column-options="visibleColumnOptions"
                    :export-fetch-fun="apiTokenLists"
                    :export-params="queryParams"
                    :export-page-size="pager.size"
                    v-model:quick-keyword="quickKeyword"
                    quick-placeholder="管理员/令牌"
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
                <el-table-column v-if="isColVisible('admin_id')" label="管理员ID" width="100" prop="admin_id" sortable="custom" />
                <!-- 管理员双行：昵称 + 用户名（操作日志页同款摆法） -->
                <el-table-column v-if="isColVisible('admin_name')" label="管理员" min-width="140" prop="admin_name">
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">{{ row.admin_name || '-' }}</div>
                            <div>{{ row.admin_username || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('terminal')" label="终端" width="120" prop="terminal">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.terminal_color)" size="small">
                            {{ row.terminal_desc || '-' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('token')"
                    label="令牌"
                    min-width="220"
                    prop="token"
                    show-overflow-tooltip
                />
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                    </template>
                </el-table-column>
                <!-- 两个时间合成一栏（照用户登录设备同款复合表头+双行摆法）；
                     admin_token 表里没有登录时间、IP 与设备名，update_time 是每个已鉴权请求都刷的续期时间，
                     所以这一栏叫「最近活跃」而不是「最后登录」 -->
                <el-table-column
                    v-if="isColVisible('times')"
                    label="最近活跃 / 过期时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #header>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('update_time')"
                            @click.stop="toggleFieldSort('update_time')"
                        >
                            最近活跃
                        </span>
                        <span> / </span>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('expire_time')"
                            @click.stop="toggleFieldSort('expire_time')"
                        >
                            过期时间
                        </span>
                    </template>
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                最近活跃：{{ row.update_time || '-' }}
                            </div>
                            <div>过期时间：{{ row.expire_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="140" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['token/detail']" type="primary" link @click="handleDetail(row)">
                            详情
                        </el-button>
                        <el-button v-perms="['token/delete']" type="danger" link @click="handleDelete(row.id)">
                            下线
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
<script lang="ts" setup name="adminToken">
import { useTablePreference } from '@/hooks/useTablePreference'
import { tagType } from '@/utils/util'
import {
    TOKEN_COLUMN_STORE_KEY as COLUMN_STORE_KEY,
    TOKEN_SIZE_STORE_KEY as SIZE_STORE_KEY
} from '@/config/storageKeys'
import { apiTokenDelete, apiTokenLists, apiTokenOptions } from '@/api/admin/token'
import { usePaging } from '@/hooks/usePaging'
import { useDefaultShowSearch } from '@/utils/cookie'
import useAppStore from '@/stores/modules/app'
import feedback from '@/utils/feedback'
import DetailDrawer from './detail.vue'

// 表格区域全屏状态（list-toolbar 全屏按钮切换，作用于本页表格卡片）
const appStore = useAppStore()

// 取值与配色档位均来自后端 TerminalEnum / AdminTokenStatusEnum
interface TokenOption {
    value: string | number
    label: string
    color: string
}
const terminalOptions = ref<TokenOption[]>([])
const statusOptions = ref<TokenOption[]>([])
const detailRef = shallowRef<InstanceType<typeof DetailDrawer>>()
const showSearch = ref(useDefaultShowSearch().value)
watch(useDefaultShowSearch(), (val) => {
    showSearch.value = val
})
const searchExpanded = ref(false)
const { tableSize, columnOptions } = useTablePreference(
    COLUMN_STORE_KEY,
    SIZE_STORE_KEY,
    [
    { key: 'id', label: 'ID', visible: true },
    { key: 'admin_id', label: '管理员ID', visible: false },
    { key: 'admin_name', label: '管理员', visible: true },
    { key: 'terminal', label: '终端', visible: true },
    { key: 'token', label: '令牌', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'times', label: '最近活跃 / 过期时间', visible: true }
    ]
)
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false
const visibleColumnOptions = computed(() => columnOptions.value.filter((col) => col.key !== 'id'))




const queryParams = reactive({
    id: '',
    admin_name: '',
    token: '',
    terminal: '' as string,
    is_valid: '',
    keyword: '',
    update_time_start: '',
    update_time_end: '',
    expire_time_start: '',
    expire_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

// 快捷搜索：高级搜索隐藏时显示，回车把词写入 keyword 一并匹配管理员昵称/令牌
const quickKeyword = ref('')
const handleQuickSearch = () => {
    queryParams.keyword = quickKeyword.value.trim()
    resetPage()
}

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiTokenLists,
    params: queryParams
})

const getOptions = async () => {
    const data = await apiTokenOptions()
    terminalOptions.value = data?.terminal || []
    statusOptions.value = data?.status || []
}

const handleDetail = (row: any) => {
    detailRef.value?.open(row.id)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('下线后该管理员在此端需重新登录，确定下线？')
    await apiTokenDelete({ id })
    getLists()
}

const handleSortChange = ({ prop, order }: { column?: unknown; prop: string | null; order: string | null }) => {
    const sortField = order ? prop || 'id' : 'id'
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

// 复合表头（最近活跃 / 过期时间）两字段各自排序：同字段点次序 desc→asc→取消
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
getOptions()
</script>
