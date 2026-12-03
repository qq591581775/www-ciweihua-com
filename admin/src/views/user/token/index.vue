<template>
    <div>
        <el-card v-if="noticeLines.length" class="!border-none mb-4" shadow="never">
            <el-alert class="user-sub-notice" type="warning" :closable="false" show-icon>
                <template #title>
                    <div class="user-sub-notice-head">
                        <span>温馨提示：</span>
                        <!-- 收起态只露第一条（放不下就省略号截断）；展开后第一条让位给下面的全部条目 -->
                        <span v-if="!noticeExpanded" class="user-sub-notice-brief">{{ noticeLines[0] }}</span>
                        <a
                            class="user-sub-notice-toggle"
                            href="#"
                            @click.prevent="noticeExpanded = !noticeExpanded"
                        >
                            {{ noticeExpanded ? '收起' : '展开' }}
                            <icon :name="noticeExpanded ? 'el-icon-ArrowUp' : 'el-icon-ArrowDown'" :size="12" />
                        </a>
                    </div>
                </template>
                <template #default>
                    <template v-if="noticeExpanded">
                        <div v-for="(line, index) in noticeLines" :key="index">{{ line }}</div>
                    </template>
                </template>
            </el-alert>
        </el-card>
        <el-card v-show="showSearch" class="!border-none mb-4" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input v-model="queryParams.id" placeholder="请输入ID" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="用户">
                        <el-input
                            v-model="queryParams.user_name"
                            placeholder="用户ID/用户名/昵称/手机号"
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
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="更新时间">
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
        <el-card class="!border-none" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>

                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="getLists"><icon name="el-icon-RefreshRight" /></el-button>
                    </el-tooltip>
                    <el-tooltip content="搜索" placement="top">
                        <el-button circle @click="showSearch = !showSearch"><icon name="el-icon-Search" /></el-button>
                    </el-tooltip>
                    <export-data :fetch-fun="apiUserTokenLists" :params="queryParams" :page-size="pager.size">
                        <template #trigger>
                            <el-tooltip content="导出" placement="top">
                                <el-button circle><icon name="el-icon-Download" /></el-button>
                            </el-tooltip>
                        </template>
                    </export-data>
                    <el-dropdown trigger="click" @command="handleDensity">
                        <el-button circle title="表格密度"><icon name="el-icon-Rank" /></el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item command="large">宽松</el-dropdown-item>
                                <el-dropdown-item command="default">默认</el-dropdown-item>
                                <el-dropdown-item command="small">紧凑</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                    <el-dropdown trigger="click" :hide-on-click="false">
                        <el-button circle title="列设置"><icon name="el-icon-Setting" /></el-button>
                        <template #dropdown>
                            <div class="column-setting" @click.stop>
                                <el-checkbox v-for="col in columnOptions" :key="col.key" v-model="col.visible">
                                    {{ col.label }}
                                </el-checkbox>
                            </div>
                        </template>
                    </el-dropdown>
                </div>
            </div>
            <el-table
                class="user-sub-table"
                :size="tableSize"
                v-loading="pager.loading"
                :data="pager.lists"
                @sort-change="handleSortChange"
            >
                <el-table-column v-if="isColVisible('id')" label="ID" width="80" fixed="left" prop="id" sortable="custom" />
                <el-table-column v-if="isColVisible('user_id')" label="用户ID" width="90" prop="user_id" sortable="custom" />
                <el-table-column
                    v-if="isColVisible('terminal')"
                    label="终端"
                    width="120"
                    prop="terminal"
                >
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.terminal_color)" size="small">
                            {{ row.terminal_desc || '-' }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('browser')"
                    label="浏览器"
                    min-width="180"
                    prop="browser"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.browser || '-' }}</template>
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
                <!-- 两个时间合成一栏（照用户列表 user-sub-stack-col 的复合表头+双行摆法）；
                     首个时间栏叫「最近活跃」与详情抽屉同词（update_time 每次请求续期，不是登录时间）；
                     两字段各自可点排序，后端白名单已含 update_time/expire_time -->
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
                        <el-button v-perms="['user.token/detail']" type="primary" link @click="handleDetail(row)">
                            详情
                        </el-button>
                        <el-button v-perms="['user.token/delete']" type="danger" link @click="handleDelete(row.id)">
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
<script lang="ts" setup name="userToken">
import { apiUserTokenDelete, apiUserTokenLists, apiUserTokenOptions } from '@/api/user/token'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import DetailDrawer from './detail.vue'

type TableSize = 'large' | 'default' | 'small'
// v3：最近活跃/过期时间合并成一个「times」栏，旧 v2 缓存的两个键作废（不留兼容 shim）
const COLUMN_STORE_KEY = 'user-token-columns-v3'
const SIZE_STORE_KEY = 'user-token-table-size'
const NOTICE_STORE_KEY = 'user-token-notice'

const route = useRoute()
// 提示内容来自这条菜单的 admin_menu.notice（在「菜单管理」里改），一行一条；留空整块不渲染。
// 菜单是登录时随 mySelf 下发、写进路由 meta 的，所以改完要重新登录或刷新页面才看得到。
const noticeLines = computed(() =>
    String((route.meta as any).notice ?? '')
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '')
)
// 默认收起，只露第一条摘要；他手动展开过才记 localStorage
const noticeExpanded = ref('1' === localStorage.getItem(NOTICE_STORE_KEY))
watch(noticeExpanded, (val) => localStorage.setItem(NOTICE_STORE_KEY, val ? '1' : '0'))
// 取值与配色档位均来自后端 TerminalEnum / UserTokenStatusEnum
interface TokenOption {
    value: string | number
    label: string
    color: string
}
const terminalOptions = ref<TokenOption[]>([])
const statusOptions = ref<TokenOption[]>([])
const detailRef = shallowRef<InstanceType<typeof DetailDrawer>>()
const showSearch = ref(true)
const searchExpanded = ref(false)
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'id', label: 'ID', visible: true },
    { key: 'user_id', label: '用户ID', visible: false },
    { key: 'terminal', label: '终端', visible: true },
    { key: 'browser', label: '浏览器', visible: true },
    { key: 'token', label: '令牌', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'times', label: '最近活跃 / 过期时间', visible: true }
])
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false

try {
    const savedSize = localStorage.getItem(SIZE_STORE_KEY)
    if (savedSize === 'large' || savedSize === 'default' || savedSize === 'small') tableSize.value = savedSize
    const savedColumns = localStorage.getItem(COLUMN_STORE_KEY)
    if (savedColumns) {
        const map = JSON.parse(savedColumns)
        columnOptions.value.forEach((col) => {
            if (typeof map[col.key] === 'boolean') col.visible = map[col.key]
        })
    }
} catch {}

watch(
    columnOptions,
    () => {
        const map: Record<string, boolean> = {}
        columnOptions.value.forEach((col) => {
            map[col.key] = col.visible
        })
        localStorage.setItem(COLUMN_STORE_KEY, JSON.stringify(map))
    },
    { deep: true }
)

const handleDensity = (size: TableSize) => {
    tableSize.value = size
    localStorage.setItem(SIZE_STORE_KEY, size)
}

const queryParams = reactive({
    id: '',
    user_name: '',
    token: '',
    terminal: '' as string,
    is_valid: '',
    update_time_start: '',
    update_time_end: '',
    expire_time_start: '',
    expire_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiUserTokenLists,
    params: queryParams
})

// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')
const getOptions = async () => {
    const data = await apiUserTokenOptions()
    terminalOptions.value = data?.terminal || []
    statusOptions.value = data?.status || []
}

const handleDetail = (row: any) => {
    detailRef.value?.open(row.id)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('下线后该设备需重新登录，确定下线？')
    await apiUserTokenDelete({ id })
    getLists()
}

const handleSortChange = ({ prop, order }: { prop: string; order: string | null }) => {
    const sortField = order ? prop : 'id'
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

// 复合表头（最近活跃 / 过期时间）两字段各自排序：同字段点次序 desc→asc→取消（照用户列表同款）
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

onActivated(() => {
    getLists()
})

getLists()
getOptions()
</script>
