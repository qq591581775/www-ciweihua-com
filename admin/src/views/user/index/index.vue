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
                <el-form
                    class="mb-[-16px] user-sub-search-fields"
                    :model="queryParams"
                    :inline="true"
                    label-width="100px"
                >
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input
                            v-model="queryParams.id"
                            placeholder="请输入ID"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="用户SN">
                        <el-input
                            v-model="queryParams.sn"
                            placeholder="请输入用户SN"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="昵称">
                        <el-input
                            v-model="queryParams.nickname"
                            placeholder="请输入昵称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="用户名">
                        <el-input
                            v-model="queryParams.username"
                            placeholder="请输入用户名"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="手机号码">
                        <el-input
                            v-model="queryParams.mobile"
                            placeholder="请输入手机号码"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="邮箱">
                        <el-input
                            v-model="queryParams.email"
                            placeholder="请输入邮箱"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="注册来源">
                        <el-select v-model="queryParams.terminal" placeholder="全部" clearable>
                            <el-option
                                v-for="item in terminalOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="用户分组">
                        <!-- 分组是字典表，选项来自 user.group/all（含停用项）：
                             用户可能正挂在后来停用的分组上，下拉里没有这一项就筛不出这批人 -->
                        <el-select v-model="queryParams.group_id" placeholder="全部" clearable>
                            <el-option label="未分组" :value="0" />
                            <el-option
                                v-for="item in groupOptions"
                                :key="item.id"
                                :label="item.name"
                                :value="item.id"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="注册时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="状态">
                        <!-- 取值、文案与配色档位都来自后端 StatusEnum（user.index/options），和列表的 status_desc 同源 -->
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
                        <icon
                            :name="searchExpanded ? 'el-icon-ArrowUp' : 'el-icon-ArrowDown'"
                            :size="12"
                        />
                    </a>
                </div>
            </div>
        </el-card>
        <el-card class="!border-none" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <!-- 左侧第一个 = 深色刷新钮，摆法照登录设备页（user/token/index.vue） -->
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>


                    <!-- 批量改分组：选项与筛选项同源（user.group/all，含停用项），
                         停用项置灰可见但选不了——后端 checkGroupId 也拦；
                         选中即弹确认，确认后整批写；没勾选就置灰，避免点了不知道改了谁 -->
                    <el-select
                        v-model="batchGroupId"
                        v-perms="['user.index/update']"
                        style="width: 150px"
                        placeholder="批量改分组"
                        :disabled="!selectedIds.length"
                        @change="(val: number) => handleBatchGroup(val)"
                    >
                        <el-option label="未分组" :value="0" />
                        <el-option
                            v-for="item in groupOptions"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                            :disabled="item.status === 0"
                        />
                    </el-select>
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
                    <export-data
                        :fetch-fun="apiUserIndexLists"
                        :params="queryParams"
                        :page-size="pager.size"
                    >
                        <template #trigger>
                            <el-tooltip content="导出" placement="top">
                                <el-button circle>
                                    <icon name="el-icon-Download" />
                                </el-button>
                            </el-tooltip>
                        </template>
                    </export-data>
                    <el-dropdown trigger="click" @command="handleDensity">
                        <el-button circle title="表格密度">
                            <icon name="el-icon-Rank" />
                        </el-button>
                        <template #dropdown>
                            <el-dropdown-menu>
                                <el-dropdown-item command="large">宽松</el-dropdown-item>
                                <el-dropdown-item command="default">默认</el-dropdown-item>
                                <el-dropdown-item command="small">紧凑</el-dropdown-item>
                            </el-dropdown-menu>
                        </template>
                    </el-dropdown>
                    <el-dropdown trigger="click" :hide-on-click="false">
                        <el-button circle title="列设置">
                            <icon name="el-icon-Setting" />
                        </el-button>
                        <template #dropdown>
                            <div class="column-setting" @click.stop>
                                <el-checkbox
                                    v-for="col in visibleColumnOptions"
                                    :key="col.key"
                                    v-model="col.visible"
                                >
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
                @selection-change="handleSelectionChange"
            >
                <el-table-column type="selection" width="48" fixed="left" />
                <el-table-column
                    v-if="isColVisible('id_sn')"
                    label="用户ID / 用户SN"
                    min-width="200"
                    fixed="left"
                    class-name="user-sub-stack-col"
                >
                    <template #header>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('id')"
                            @click.stop="toggleFieldSort('id')"
                        >
                            用户ID
                        </span>
                        <span> / </span>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('sn')"
                            @click.stop="toggleFieldSort('sn')"
                        >
                            用户SN
                        </span>
                    </template>
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">用户ID：{{ row.id }}</div>
                            <div>用户SN：{{ row.sn || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('avatar')"
                    label="头像"
                    width="70"
                    align="center"
                    class-name="user-avatar-col"
                    label-class-name="user-avatar-col"
                >
                    <template #default="{ row }">
                        <el-avatar
                            class="user-avatar"
                            :src="row.avatar_desc || row.avatar"
                            :size="tableSize === 'small' ? 24 : 32"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('account')"
                    label="昵称 / 用户名"
                    min-width="200"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                昵称：{{ row.nickname || '-' }}
                            </div>
                            <div>用户名：{{ row.username || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('contact')"
                    label="手机号码 / 邮箱"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                手机号码：{{ row.mobile || '-' }}
                            </div>
                            <div>邮箱：{{ row.email || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('register')"
                    label="注册来源 / 注册时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                    prop="create_time"
                    sortable="custom"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                注册来源：{{ row.terminal_desc || '-' }}
                            </div>
                            <div>注册时间：{{ row.create_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('group')"
                    label="用户分组"
                    min-width="180"
                    class-name="user-sub-stack-col"
                >
                    <!-- 只读展示：归属由后端把 group_id 翻成 group_name 下发。
                         要改只能勾选用户后用工具栏的「批量改分组」，行内不放编辑控件 -->
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                用户分组：{{ row.group_name || '未分组' }}
                            </div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['user.index/update']"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="90" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['user.index/detail']"
                            type="primary"
                            link
                            @click="handleDetail(row)"
                        >
                            详情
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
<script lang="ts" setup name="userLists">
import {
    apiUserIndexLists,
    apiUserIndexOptions,
    apiUserIndexUpdate
} from '@/api/user/index'
import { apiUserGroupAll } from '@/api/user/group'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import DetailDrawer from './detail.vue'

type TableSize = 'large' | 'default' | 'small'

// v8：用户等级 / 标签下线，列缓存结构变化
const COLUMN_STORE_KEY = 'user-index-columns-v8'
const SIZE_STORE_KEY = 'user-index-table-size'
const NOTICE_STORE_KEY = 'user-index-notice'

// 提示内容来自这条菜单的 admin_menu.notice（在「菜单管理」里改），一行一条；留空整块不渲染。
// 菜单是登录时随 mySelf 下发、写进路由 meta 的，所以改完要重新登录或刷新页面才看得到。
const route = useRoute()
const noticeLines = computed(() =>
    String((route.meta as any).notice ?? '')
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '')
)
// 本条默认**收起**（用户 2026-10-25 点名）：第一次进页只露第一条摘要；他点过展开/收起后按记忆走
const noticeExpanded = ref('1' === localStorage.getItem(NOTICE_STORE_KEY))
watch(noticeExpanded, (val) => localStorage.setItem(NOTICE_STORE_KEY, val ? '1' : '0'))

const detailRef = shallowRef<InstanceType<typeof DetailDrawer>>()
const showSearch = ref(true)
const searchExpanded = ref(false)
const selectedIds = ref<number[]>([])
// 批量改归属的两个下拉：只承载选择，落库后立刻清空，不做持久值
const batchGroupId = ref<number | undefined>(undefined)
const terminalOptions = ref<{ value: string; label: string; color: string }[]>([])
const statusOptions = ref<{ value: number; label: string; color: string }[]>([])
// 分组字典（user.group/all）：筛选项与批量改分组下拉同源，含停用项
const groupOptions = ref<{ id: number; name: string; status: number }[]>([])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'id_sn', label: '用户ID / 用户SN', visible: true },
    { key: 'avatar', label: '头像', visible: true },
    { key: 'account', label: '昵称 / 用户名', visible: true },
    { key: 'contact', label: '手机号码 / 邮箱', visible: true },
    { key: 'register', label: '注册来源 / 注册时间', visible: true },
    { key: 'group', label: '用户分组', visible: true },
    { key: 'status', label: '状态', visible: true }
])

const isColVisible = (key: string) => {
    return columnOptions.value.find((col) => col.key === key)?.visible !== false
}

// 列设置下拉只列当前表格真正渲染的列
const visibleColumnOptions = computed(() => columnOptions.value)

try {
    const savedSize = localStorage.getItem(SIZE_STORE_KEY)
    if (savedSize === 'large' || savedSize === 'default' || savedSize === 'small') {
        tableSize.value = savedSize
    }
    const savedColumns = localStorage.getItem(COLUMN_STORE_KEY)
    if (savedColumns) {
        const map = JSON.parse(savedColumns)
        columnOptions.value.forEach((col) => {
            if (typeof map[col.key] === 'boolean') {
                col.visible = map[col.key]
            }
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

const handleDetail = (row: any) => {
    detailRef.value?.open(row.id)
}

const handleSelectionChange = (rows: any[]) => {
    selectedIds.value = rows.map((row: any) => row.id)
}

// 批量改分组走 user.index/update（后端 id 收数组，整批一条 UPDATE），
// 行内不放编辑控件，这里是分组归属的唯一入口
const handleBatchGroup = async (groupId: number) => {
    const ids = selectedIds.value
    const name = 0 === groupId ? '未分组' : groupOptions.value.find((item) => item.id === groupId)?.name
    // 先复位再问：取消确认框或写入失败，下拉都不会留着刚选的那一项
    batchGroupId.value = undefined
    if (!ids.length || !name) {
        return
    }
    await feedback.confirm(`确定把选中的 ${ids.length} 个用户改到分组「${name}」？`)
    await apiUserIndexUpdate({
        id: ids,
        update_field: 'group_id',
        update_value: groupId
    })
    selectedIds.value = []
    getLists()
}

const handleStatusChange = async (row: any) => {
    try {
        await apiUserIndexUpdate({
            id: row.id,
            update_field: 'status',
            update_value: row.status
        })
    } catch {
        row.status = row.status === 1 ? 0 : 1
    }
}

const queryParams = reactive({
    id: '',
    sn: '',
    nickname: '',
    username: '',
    mobile: '',
    email: '',
    terminal: '',
    group_id: '' as string | number,
    status: '',
    create_time_start: '',
    create_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiUserIndexLists,
    params: queryParams
})

const handleSortChange = ({ prop, order }: { prop: string | null; order: string | null }) => {
    const sortField = order ? prop : 'id'
    // 排序被取消（order 为 null）时回落到主键；prop 为 null 理论上不会到这，兜底防呆
    if (!sortField) {
        return
    }
    const sortOrder = order === 'ascending' ? 'asc' : 'desc'
    if (queryParams.sort_field === sortField && queryParams.sort_order === sortOrder) {
        return
    }
    queryParams.sort_field = sortField
    queryParams.sort_order = sortOrder
    resetPage()
}

const sortClass = (field: string) => {
    if (queryParams.sort_field !== field) {
        return ''
    }
    return queryParams.sort_order === 'asc' ? 'is-asc' : 'is-desc'
}

// 复合表头（用户ID / 用户SN）里两个字段各自排序：同字段点次序 desc→asc→取消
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

const loadOptions = async () => {
    // 注册终端 / 状态下拉：核心枚举字典
    const options = await apiUserIndexOptions()
    terminalOptions.value = options?.terminal || []
    statusOptions.value = options?.status || []
    // 分组字典按 sort 倒序、id 正序返回，筛选项与批量改分组下拉同一份
    groupOptions.value = await apiUserGroupAll()
}

loadOptions()
getLists()
</script>
<style scoped>
/* 搜索区/表格/温馨提示/列设置的通用样式在 assets/styles/list.css（user-sub-* 全局类），
   本页只留头像列自己的规则，避免整份重复定义两头改。 */
.user-sub-table :deep(.user-avatar-col .cell) {
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    overflow: visible;
    text-overflow: clip;
}
.user-sub-table :deep(.user-avatar) {
    display: block;
    flex-shrink: 0;
}
</style>
