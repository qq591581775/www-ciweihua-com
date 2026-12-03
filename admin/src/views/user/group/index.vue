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
                    <el-form-item class="user-sub-search-item" label="分组名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入分组名称"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
                        <!-- 取值、文案与配色档位都来自后端 StatusEnum（user.group/options），和列表的 status_desc 同源 -->
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option
                                v-for="item in statusOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="备注">
                        <el-input
                            v-model="queryParams.remark"
                            placeholder="请输入备注关键词"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="排序区间">
                        <div class="user-sub-num-range">
                            <el-input v-model="queryParams.sort_min" placeholder="最小值" clearable />
                            <span class="user-sub-num-range__sep">-</span>
                            <el-input v-model="queryParams.sort_max" placeholder="最大值" clearable />
                        </div>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="创建时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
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
                        <el-button type="info" @click="refreshPage">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['user.group/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增分组
                    </el-button>



                </div>
                <div class="flex items-center space-x-2 shrink-0">
                    <el-tooltip content="搜索" placement="top">
                        <el-button circle @click="showSearch = !showSearch">
                            <icon name="el-icon-Search" />
                        </el-button>
                    </el-tooltip>
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="refreshPage">
                            <icon name="el-icon-RefreshRight" />
                        </el-button>
                    </el-tooltip>
                    <export-data
                        :fetch-fun="apiUserGroupLists"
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
            >
                <el-table-column
                    v-if="isColVisible('id')"
                    label="ID"
                    width="80"
                    fixed="left"
                    prop="id"
                    sortable="custom"
                />
                <el-table-column
                    v-if="isColVisible('name')"
                    label="分组名称"
                    min-width="160"
                    prop="name"
                    sortable="custom"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('sort')"
                    label="排序"
                    width="90"
                    prop="sort"
                    sortable="custom"
                    align="center"
                />
                <el-table-column
                    v-if="isColVisible('user_count')"
                    label="用户数"
                    width="90"
                    align="center"
                >
                    <template #default="{ row }">
                        <span :class="row.user_count > 0 ? 'text-tx-primary' : 'text-tx-placeholder'">
                            {{ row.user_count }}
                        </span>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['user.group/update']"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('remark')"
                    label="备注"
                    min-width="200"
                    prop="remark"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.remark || '-' }}</template>
                </el-table-column>
                <!-- 两个时间合成一栏（照登录设备页 user/token/index.vue 的双行摆法），
                     两字段各自可点排序，后端排序白名单已含 create_time/update_time -->
                <el-table-column
                    v-if="isColVisible('times')"
                    label="创建时间 / 更新时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #header>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('create_time')"
                            @click.stop="toggleFieldSort('create_time')"
                        >
                            创建时间
                        </span>
                        <span> / </span>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('update_time')"
                            @click.stop="toggleFieldSort('update_time')"
                        >
                            更新时间
                        </span>
                    </template>
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                创建时间：{{ row.create_time || '-' }}
                            </div>
                            <div>更新时间：{{ row.update_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['user.group/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['user.group/delete']"
                            type="danger"
                            link
                            @click="handleDelete(row)"
                        >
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
            :status-options="statusOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="userGroupLists">
import {
    apiUserGroupDelete,
    apiUserGroupLists,
    apiUserGroupOptions,
    apiUserGroupStat,
    apiUserGroupUpdate
} from '@/api/user/group'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

type TableSize = 'large' | 'default' | 'small'

const COLUMN_STORE_KEY = 'user-group-columns-v1'
const SIZE_STORE_KEY = 'user-group-table-size'
const NOTICE_STORE_KEY = 'user-group-notice'

// 顶部汇总走 user.group/stat，不受下面的筛选影响（列表页规范：统计与列表分离）
const statCards = [
    { key: 'total', label: '分组总数' },
    { key: 'enabled', label: '启用中' },
    { key: 'occupied', label: '有人的分组' },
    { key: 'users', label: '用户总数' }
] as const
const stat = reactive<Record<string, number>>({})

// 提示内容来自这条菜单的 admin_menu.notice（在「菜单管理」里改），一行一条；留空整块不渲染。
// 菜单是登录时随 mySelf 下发、写进路由 meta 的，所以改完要重新登录或刷新页面才看得到。
const route = useRoute()
const noticeLines = computed(() =>
    String((route.meta as any).notice ?? '')
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '')
)
// 本页默认收起，只露第一条摘要；点过展开/收起后按记忆走
const noticeExpanded = ref('1' === localStorage.getItem(NOTICE_STORE_KEY))
watch(noticeExpanded, (val) => localStorage.setItem(NOTICE_STORE_KEY, val ? '1' : '0'))

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(false)
const statusOptions = ref<{ value: number; label: string; color: string }[]>([])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'id', label: 'ID', visible: true },
    { key: 'name', label: '分组名称', visible: true },
    { key: 'sort', label: '排序', visible: true },
    { key: 'user_count', label: '用户数', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'remark', label: '备注', visible: true },
    { key: 'times', label: '创建时间 / 更新时间', visible: true }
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

const queryParams = reactive({
    id: '',
    name: '',
    remark: '',
    status: '' as string | number,
    sort_min: '',
    sort_max: '',
    create_time_start: '',
    create_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiUserGroupLists,
    params: queryParams
})

const getStat = async () => {
    Object.assign(stat, await apiUserGroupStat())
}

// 列表与汇总同源，任何改动后两个都要刷，否则卡片数字和表格对不上
const refreshPage = () => {
    getLists()
    getStat()
}

const handleSortChange = ({ prop, order }: { prop: string | null; order: string | null }) => {
    const sortField = order ? prop : 'id'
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

// 复合表头（创建时间 / 更新时间）里两个字段各自排序：同字段点次序 desc→asc→取消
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

const handleStatusChange = async (row: any) => {
    try {
        await apiUserGroupUpdate({
            id: row.id,
            update_field: 'status',
            update_value: row.status
        })
        getStat()
    } catch {
        row.status = row.status === 1 ? 0 : 1
    }
}

// 删分组后端会先拦「下面还有用户」，错误文案直接弹出来，前端不预先算占用
const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除分组「${row.name}」？`)
    await apiUserGroupDelete({ id: row.id })
    refreshPage()
}

const loadOptions = async () => {
    // 状态下拉：核心枚举字典
    const options = await apiUserGroupOptions()
    statusOptions.value = options?.status || []
}

onActivated(() => {
    refreshPage()
})

loadOptions()
refreshPage()
</script>
