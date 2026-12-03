<template>
    <div>
        <el-card v-show="showSearch" class="!border-none mb-3" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="ID">
                        <el-input v-model="queryParams.id" placeholder="请输入ID" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="用户名">
                        <el-input v-model="queryParams.username" placeholder="请输入用户名" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="昵称">
                        <el-input v-model="queryParams.nickname" placeholder="请输入昵称" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="角色">
                        <el-select v-model="queryParams.role_id" placeholder="全部" clearable>
                            <el-option
                                v-for="item in optionsData.role"
                                :key="item.id"
                                :label="item.name"
                                :value="item.id"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="手机号">
                        <el-input v-model="queryParams.mobile" placeholder="请输入手机号" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="邮箱">
                        <el-input v-model="queryParams.email" placeholder="请输入邮箱" clearable @keyup.enter="resetPage" />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="状态">
                        <!-- 取值、文案与配色档位都来自后端 StatusEnum（admin/options），这里不再写死 -->
                        <el-select v-model="queryParams.status" placeholder="全部" clearable>
                            <el-option
                                v-for="item in statusOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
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
        <el-card class="!border-none mb-3" shadow="never" :class="{ 'table-fullscreen': appStore.mainFullscreen }">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="getLists">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['admin/add']" type="primary" @click="handleAdd">新增</el-button>
                </div>
                <list-toolbar
                    v-model:show-search="showSearch"
                    v-model:density="tableSize"
                    :column-options="visibleColumnOptions"
                    :export-fetch-fun="apiAdminLists"
                    :export-params="queryParams"
                    :export-page-size="pager.size"
                    v-model:quick-keyword="quickKeyword"
                    quick-placeholder="用户名/手机号/邮箱"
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
                            class="user-avatar cursor-pointer"
                            :src="row.avatar_desc || row.avatar"
                            :size="tableSize === 'small' ? 24 : 32"
                            @click="previewAvatar(row)"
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
                            <div class="user-sub-cell-stack__main">昵称：{{ row.nickname || '-' }}</div>
                            <div>用户名：{{ row.username || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('contact')"
                    label="手机号 / 邮箱"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">手机号：{{ row.mobile || '-' }}</div>
                            <div>邮箱：{{ row.email || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('role')"
                    label="角色"
                    min-width="160"
                    prop="role_name"
                >
                    <template #default="{ row }">
                        <!-- 标签模式：一个管理员可绑定多个角色 -->
                        <template v-if="row.role_list?.length">
                            <el-tag
                                v-for="(name, index) in row.role_list"
                                :key="index"
                                class="mr-1 mb-1"
                                type="primary"
                                effect="plain"
                                size="small"
                            >
                                {{ name }}
                            </el-tag>
                        </template>
                        <span v-else>-</span>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <!-- 超管恒显文案不可切；非超管显示开关（展示层开关，不做数据级权限） -->
                        <template v-if="row.root == 1">
                            <el-tag :type="tagType(row.status_color)" size="small">{{ row.status_desc }}</el-tag>
                        </template>
                        <el-switch
                            v-else
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            :loading="statusLoading === row.id"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('times')"
                    label="创建 / 更新时间"
                    min-width="200"
                    class-name="user-sub-stack-col"
                >
                    <template #header>
                        <span
                            class="user-sub-th-sort"
                            :class="sortClass('create_time')"
                            @click.stop="toggleFieldSort('create_time')"
                        >
                            创建 / 更新时间
                        </span>
                    </template>
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">创建时间：{{ row.create_time || '-' }}</div>
                            <div>更新时间：{{ row.update_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="130" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['admin/edit']" type="primary" link @click="handleEdit(row)">
                            编辑
                        </el-button>
                        <el-button
                            v-if="row.root != 1"
                            v-perms="['admin/delete']"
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
        <edit-popup v-if="showEdit" ref="editRef" @success="getLists" @close="showEdit = false" />
        <!-- 头像点击放大预览 -->
        <el-image-viewer
            v-if="showAvatarPreview && avatarPreviewUrl"
            :url-list="[avatarPreviewUrl]"
            hide-on-click-modal
            @close="showAvatarPreview = false"
        />
    </div>
</template>
<script lang="ts" setup name="admin">
import { useTablePreference } from '@/hooks/useTablePreference'
import { tagType } from '@/utils/util'
import {
    apiAdminDelete,
    apiAdminEdit,
    apiAdminLists,
    apiAdminOptions
} from '@/api/admin/admin'
import { apiRoleAll } from '@/api/admin/role'
import { useDictOptions } from '@/hooks/useDictOptions'
import { useDateShortcut } from '@/hooks/useDateShortcut'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

import { COLUMN_STORE_KEY, SIZE_STORE_KEY } from '@/config/storageKeys'
import { useDefaultShowSearch } from '@/utils/cookie'
import useAppStore from '@/stores/modules/app'
import EditPopup from './edit.vue'

// 表格区域全屏状态（list-toolbar 全屏按钮切换，作用于本页表格卡片）
const appStore = useAppStore()

// 状态字典：取值/文案/配色档位均来自后端 StatusEnum
interface StatusOption {
    value: number
    label: string
    color: string
}
const statusOptions = ref<StatusOption[]>([])

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showEdit = ref(false)
// 初始显隐受主题设置「默认开启搜索区域」控制（cookie 记录，默认隐藏）。
// 绑定全局响应式 ref，主题设置切换后当前页立即联动（无需刷新）
const showSearch = ref(useDefaultShowSearch().value)
watch(useDefaultShowSearch(), (val) => {
    showSearch.value = val
})
const searchExpanded = ref(false)

// 快捷搜索：高级搜索隐藏时显示，回车把词写入 keyword 一并匹配用户名/手机号/邮箱
const quickKeyword = ref('')
const handleQuickSearch = () => {
    queryParams.keyword = quickKeyword.value.trim()
    resetPage()
}

// 头像点击放大预览
const avatarPreviewUrl = ref('')
const showAvatarPreview = ref(false)
const previewAvatar = (row: any) => {
    avatarPreviewUrl.value = row.avatar_desc || row.avatar || ''
    showAvatarPreview.value = true
}

// 状态开关 loading 行
const statusLoading = ref<number | null>(null)
const handleStatusChange = async (row: any) => {
    statusLoading.value = row.id
    try {
        await apiAdminEdit({ id: row.id, status: row.status })
        feedback.msgSuccess(row.status === 1 ? '启用成功' : '禁用成功')
        getLists()
    } catch {
        // 失败回滚开关状态，重新拉一次列表保证一致
        getLists()
    } finally {
        statusLoading.value = null
    }
}

const { tableSize, columnOptions } = useTablePreference(
    COLUMN_STORE_KEY,
    SIZE_STORE_KEY,
    [
    { key: 'id', label: 'ID', visible: true },
    { key: 'avatar', label: '头像', visible: true },
    { key: 'account', label: '昵称 / 用户名', visible: true },
    { key: 'contact', label: '手机号 / 邮箱', visible: true },
    { key: 'role', label: '角色', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'times', label: '创建 / 更新时间', visible: true }
    ]
)
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false
// 列设置只列当前可用的列：ID 恒显不给出勾选
const visibleColumnOptions = computed(() =>
    columnOptions.value.filter((col) => col.key !== 'id')
)




const queryParams = reactive({
    id: '',
    username: '',
    nickname: '',
    mobile: '',
    email: '',
    keyword: '',
    role_id: '' as string | number,
    status: '' as string | number,
    create_time_start: '',
    create_time_end: '',
    update_time_start: '',
    update_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const { pager, getLists, resetParams, resetPage } = usePaging({
    fetchFun: apiAdminLists,
    params: queryParams
})

// 快捷时间：作用于创建时间，选中/取消后按第一页重新查询
const { shortcutIndex, handleDateShortcut } = useDateShortcut(queryParams, () => resetPage())

const getOptions = async () => {
    const data = await apiAdminOptions()
    statusOptions.value = data?.status || []
}


const handleAdd = async () => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('add')
}

const handleEdit = async (data: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('edit')
    editRef.value?.setFormData(data)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('确定要删除该管理员？删除后其登录令牌会全部过期')
    await apiAdminDelete({ id })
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

// 复合表头（创建时间 / 最近登录）两字段各自排序：同字段点次序 desc→asc→取消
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

const { optionsData } = useDictOptions<{
    role: any[]
}>({
    role: {
        api: apiRoleAll
    }
})

// 组件在 keep-alive 内：首次挂载也会触发 onActivated，所以只在这里加载，避免 setup 兜底造成重复请求
onActivated(() => {
    getLists()
})
getOptions()
</script>
