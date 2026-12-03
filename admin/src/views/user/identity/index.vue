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
                    <el-form-item class="user-sub-search-item" label="用户">
                        <el-input
                            v-model="queryParams.user_name"
                            placeholder="用户ID/用户名/昵称/手机号"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <!-- 收起态固定这四个：跟搜索区四列栅格刚好一行排满，都是最常用的文本项；状态挪到展开区，页签已在切换它 -->
                    <el-form-item class="user-sub-search-item" label="真实姓名">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入真实姓名"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="证件号">
                        <el-input
                            v-model="queryParams.id_card"
                            placeholder="请输入证件号"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="状态">
                        <!-- 取值、文案与配色档位都来自后端 UserIdentityStatusEnum（user.identity/options） -->
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option
                                v-for="item in statusOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="性别">
                        <el-select v-model="queryParams.sex" placeholder="全部" clearable>
                            <el-option
                                v-for="item in sexOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="民族">
                        <el-select v-model="queryParams.nation" placeholder="全部" clearable filterable>
                            <el-option
                                v-for="item in nationOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="生日">
                        <daterange-picker
                            v-model:startTime="queryParams.birthday_start"
                            v-model:endTime="queryParams.birthday_end"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="证件住址">
                        <el-input
                            v-model="queryParams.address"
                            placeholder="请输入证件住址"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="创建时间">
                        <daterange-picker
                            v-model:startTime="queryParams.create_time_start"
                            v-model:endTime="queryParams.create_time_end"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="更新时间">
                        <daterange-picker
                            v-model:startTime="queryParams.update_time_start"
                            v-model:endTime="queryParams.update_time_end"
                        />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="resetPage">查询</el-button>
                    <el-button @click="handleResetParams">重置</el-button>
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
                        :fetch-fun="apiUserIdentityLists"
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
                                <el-checkbox v-for="col in columnOptions" :key="col.key" v-model="col.visible">
                                    {{ col.label }}
                                </el-checkbox>
                            </div>
                        </template>
                    </el-dropdown>
                </div>
            </div>
            <el-tabs v-model="activeTab" @tab-change="handleTabChange">
                <el-tab-pane
                    v-for="(item, index) in tabLists"
                    :key="index"
                    :label="`${item.name}(${pager.extend[item.numKey] ?? 0})`"
                    :name="index"
                    lazy
                />
            </el-tabs>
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
                    v-if="isColVisible('username')"
                    label="用户"
                    min-width="130"
                    prop="username"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('name')"
                    label="真实姓名"
                    min-width="100"
                    prop="name"
                    show-overflow-tooltip
                />
                <el-table-column
                    v-if="isColVisible('id_card')"
                    label="证件号"
                    width="170"
                    prop="id_card"
                    sortable="custom"
                    show-overflow-tooltip
                />
                <el-table-column v-if="isColVisible('sex')" label="性别" width="70">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.sex_color)" size="small">{{ row.sex_desc || '-' }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('birthday')" label="生日" width="110" prop="birthday">
                    <template #default="{ row }">{{ row.birthday || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('nation')" label="民族" width="100" prop="nation">
                    <template #default="{ row }">{{ row.nation || '-' }}</template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('address')"
                    label="证件住址"
                    min-width="180"
                    prop="address"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.address || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                    </template>
                </el-table-column>
                <!-- 两个时间合成一栏（照地址页 user/address/index.vue 的双行摆法），两字段各自可点排序 -->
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
                            <div class="user-sub-cell-stack__main">创建时间：{{ row.create_time || '-' }}</div>
                            <div>更新时间：{{ row.update_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="150" fixed="right">
                    <template #default="{ row }">
                        <!-- 已认证的记录也留入口：民族/住址/签发机关这些卡面栏可能事后才发现写错了，
                             没有这个入口就只能删掉让用户重交一次，把已通过的人踢回待审核 -->
                        <el-button
                            v-perms="['user.identity/audit']"
                            type="primary"
                            link
                            @click="openAudit(row)"
                        >
                            审核
                        </el-button>
                        <el-button
                            v-perms="['user.identity/detail']"
                            type="primary"
                            link
                            @click="handleDetail(row)"
                        >
                            详情
                        </el-button>
                        <el-button
                            v-perms="['user.identity/delete']"
                            type="danger"
                            link
                            @click="handleDelete(row.id)"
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
        <detail-drawer ref="detailRef" />
        <audit-dialog v-model:show="auditVisible" :id="auditId" @success="getLists" />
    </div>
</template>
<script lang="ts" setup name="userIdentityLists">
import { apiUserIdentityDelete, apiUserIdentityLists, apiUserIdentityOptions } from '@/api/user/identity'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import DetailDrawer from './detail.vue'
import AuditDialog from './audit.vue'

type TableSize = 'large' | 'default' | 'small'

const COLUMN_STORE_KEY = 'user-identity-columns-v1'
const SIZE_STORE_KEY = 'user-identity-table-size'
const NOTICE_STORE_KEY = 'user-identity-notice'

// 取值与配色档位均来自后端 UserIdentityStatusEnum / UserSexEnum / UserNationEnum
interface StatusOption {
    value: number
    label: string
    color: string
}
interface NameOption {
    value: number
    label: string
}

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

const statusOptions = ref<StatusOption[]>([])
const sexOptions = ref<NameOption[]>([])
const nationOptions = ref<{ value: string; label: string }[]>([])
const detailRef = shallowRef<InstanceType<typeof DetailDrawer>>()
const showSearch = ref(true)
const searchExpanded = ref(false)
const tableSize = ref<TableSize>('default')
const auditVisible = ref(false)
const auditId = ref(0)
const activeTab = ref(0)
const columnOptions = ref([
    { key: 'id', label: 'ID', visible: true },
    { key: 'username', label: '用户', visible: true },
    { key: 'name', label: '真实姓名', visible: true },
    { key: 'id_card', label: '证件号', visible: true },
    { key: 'sex', label: '性别', visible: true },
    { key: 'birthday', label: '生日', visible: true },
    { key: 'nation', label: '民族', visible: true },
    { key: 'address', label: '证件住址', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'times', label: '创建时间 / 更新时间', visible: true }
])

const isColVisible = (key: string) => {
    return columnOptions.value.find((col) => col.key === key)?.visible !== false
}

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
    user_name: '',
    name: '',
    id_card: '',
    sex: '' as string | number,
    nation: '',
    address: '',
    status: '' as string | number,
    birthday_start: '',
    birthday_end: '',
    create_time_start: '',
    create_time_end: '',
    update_time_start: '',
    update_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiUserIdentityLists,
    params: queryParams
})

// 页签与筛选区的「状态」是同一个字段：页签由枚举下发，「全部」是前端补的第一项
const tabLists = computed(() => [
    { name: '全部', value: '' as string | number, numKey: 'total' },
    ...statusOptions.value.map((item) => ({ name: item.label, value: item.value, numKey: `status_${item.value}` }))
])

const handleTabChange = (index: any) => {
    queryParams.status = tabLists.value[index].value
    resetPage()
}

// 用筛选区状态下拉时，页签跟着走，两处不能各显示各的
watch(
    () => queryParams.status,
    (status) => {
        const index = tabLists.value.findIndex((tab) => String(tab.value) === String(status ?? ''))
        if (index >= 0) activeTab.value = index
    }
)

const handleResetParams = () => {
    activeTab.value = 0
    resetParams()
}

// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')

const getOptions = async () => {
    const options = await apiUserIdentityOptions()
    statusOptions.value = options?.status || []
    sexOptions.value = options?.sex || []
    nationOptions.value = options?.nation || []
}

const handleDetail = (row: any) => {
    detailRef.value?.open(row.id)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('删除后该用户需要重新提交实名，确定删除？')
    await apiUserIdentityDelete({ id })
    // 页签上的计数来自 lists 响应的 extend，重取列表即同步
    getLists()
}

const openAudit = (row: any) => {
    detailRef.value?.close?.()
    auditId.value = row.id
    auditVisible.value = true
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
    if (queryParams.sort_field !== field) return ''
    return queryParams.sort_order === 'asc' ? 'is-asc' : 'is-desc'
}

// 复合表头（创建时间 / 更新时间）两字段各自排序：同字段点次序 desc→asc→取消（照地址页同款）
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
