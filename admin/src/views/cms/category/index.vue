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
                    <el-form-item class="user-sub-search-item" label="栏目名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入栏目名称"
                            clearable
                            @keyup.enter="applyFilter"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="栏目类型">
                        <!-- 取值、文案与配色档位都来自后端 CmsCategoryTypeEnum（cms.category/options） -->
                        <el-select v-model="queryParams.type" placeholder="全部" clearable>
                            <el-option
                                v-for="item in typeOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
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
                            @keyup.enter="applyFilter"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="ID">
                        <el-input
                            v-model="queryParams.id"
                            placeholder="请输入栏目ID"
                            clearable
                            @keyup.enter="applyFilter"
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
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="更新时间">
                        <daterange-picker
                            v-model:startTime="queryParams.update_time_start"
                            v-model:endTime="queryParams.update_time_end"
                        />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="applyFilter">查询</el-button>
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
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="refreshPage">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['cms.category/add']" type="primary" @click="handleAdd()">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增栏目
                    </el-button>
                    <el-button @click="handleExpand">
                        <template #icon><icon name="el-icon-FullScreen" /></template>
                        展开/折叠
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
                        :fetch-fun="apiCmsCategoryLists"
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
                ref="tableRef"
                class="user-sub-table"
                :size="tableSize"
                v-loading="pager.loading"
                :data="pager.lists"
                row-key="id"
                :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
            >
                <el-table-column
                    v-if="isColVisible('name')"
                    label="栏目名称"
                    min-width="200"
                    fixed="left"
                    prop="name"
                    show-overflow-tooltip
                />
                <el-table-column v-if="isColVisible('id')" label="ID" width="80" prop="id" />
                <el-table-column v-if="isColVisible('type')" label="类型" width="110" prop="type">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.type_color)" size="small">{{ row.type_desc }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('image')" label="图片" width="80" align="center">
                    <template #default="{ row }">
                        <div class="flex justify-center" v-if="row.image_desc">
                            <el-image
                                :src="row.image_desc"
                                :preview-src-list="[row.image_desc]"
                                fit="cover"
                                class="w-[40px] h-[28px] rounded"
                            />
                        </div>
                        <span v-else class="text-tx-placeholder">-</span>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('link_url')"
                    label="外部链接"
                    min-width="180"
                    prop="link_url"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.link_url || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('sort')" label="排序" width="80" prop="sort" />
                <el-table-column v-if="isColVisible('status')" label="状态" width="90">
                    <template #default="{ row }">
                        <!-- 关掉即从前台导航里消失，但文章仍挂在该栏目下，所以列表照常显示这一行 -->
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.category/update']"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('remark')"
                    label="备注"
                    min-width="160"
                    prop="remark"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.remark || '-' }}</template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('times')"
                    label="创建时间 / 更新时间"
                    min-width="220"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div class="user-sub-cell-stack__main">
                                创建时间：{{ row.create_time || '-' }}
                            </div>
                            <div>更新时间：{{ row.update_time || '-' }}</div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="操作" width="180" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.category/add']"
                            type="primary"
                            link
                            @click="handleAdd(row)"
                        >
                            新增子项
                        </el-button>
                        <el-button
                            v-perms="['cms.category/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-perms="['cms.category/delete']"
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
        <edit-popup
            v-if="showEdit"
            ref="editRef"
            :type-options="typeOptions"
            :status-options="statusOptions"
            :tree="treeOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="cmsCategoryLists">
import type { ElTable } from 'element-plus'

import {
    apiCmsCategoryDelete,
    apiCmsCategoryLists,
    apiCmsCategoryOptions,
    apiCmsCategoryStat,
    apiCmsCategoryTree,
    apiCmsCategoryUpdate
} from '@/api/cms/category'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

type TableSize = 'large' | 'default' | 'small'

const COLUMN_STORE_KEY = 'cms-category-columns-v1'
const SIZE_STORE_KEY = 'cms-category-table-size'
const NOTICE_STORE_KEY = 'cms-category-notice'

// 顶部汇总走 cms.category/stat，不受下面的筛选影响（列表页规范：统计与列表分离）
const statCards = [
    { key: 'total', label: '栏目总数' },
    { key: 'show', label: '显示中' },
    { key: 'occupied', label: '有文章的栏目' },
    { key: 'articles', label: '文章总数' }
] as const
const stat = reactive<Record<string, number>>({})

interface DictOption {
    value: number | string
    label: string
    color: string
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

const tableRef = shallowRef<InstanceType<typeof ElTable>>()
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
let isExpand = false
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(false)
const typeOptions = ref<DictOption[]>([])
const statusOptions = ref<DictOption[]>([])
const treeOptions = ref<any[]>([])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'name', label: '栏目名称', visible: true },
    { key: 'id', label: 'ID', visible: true },
    { key: 'type', label: '类型', visible: true },
    { key: 'image', label: '图片', visible: true },
    { key: 'link_url', label: '外部链接', visible: true },
    { key: 'sort', label: '排序', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'remark', label: '备注', visible: true },
    { key: 'times', label: '创建时间 / 更新时间', visible: true }
])

const isColVisible = (key: string) => {
    return columnOptions.value.find((col) => col.key === key)?.visible !== false
}

// 栏目名称是树的第一列，关掉会把整棵树挤没，所以不进列设置
const visibleColumnOptions = computed(() => columnOptions.value.filter((col) => col.key !== 'name'))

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

// 整表一次取回再转成树：本页有筛选、没有分页，也不做表头排序（树形表格按层级展开，列头排序会把父子拆开）
const queryParams = reactive({
    id: '',
    name: '',
    type: '' as string,
    status: '' as string | number,
    remark: '',
    sort_min: '',
    sort_max: '',
    create_time_start: '',
    create_time_end: '',
    update_time_start: '',
    update_time_end: ''
})

const { pager, getLists, resetParams } = usePaging({
    fetchFun: apiCmsCategoryLists,
    params: queryParams
})

// 命中的子栏埋在父级下，折叠着的树看着像没查到，所以筛完自动全部展开
const applyFilter = async () => {
    await getLists()
    await nextTick()
    isExpand = true
    toggleExpand(pager.lists, true)
}

// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')

const getStat = async () => {
    Object.assign(stat, await apiCmsCategoryStat())
}

// 树与栏目列表同源：编辑弹窗的「上级栏目」和文章表单都吃这份树，改动后得一起刷
const getTree = async () => {
    treeOptions.value = (await apiCmsCategoryTree()) || []
}

const refreshPage = () => {
    getLists()
    getStat()
    getTree()
}

// 开关绑的是行数据：接口失败时改回原值，界面不会停在「看着生效了」的假状态
const handleStatusChange = async (row: any) => {
    try {
        await apiCmsCategoryUpdate({
            id: row.id,
            update_field: 'status',
            update_value: row.status
        })
        getStat()
    } catch {
        row.status = row.status === 1 ? 0 : 1
    }
}

const handleAdd = async (row?: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('add')
    if (row) editRef.value?.setFormData({ pid: row.id })
}

const handleEdit = async (row: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('edit')
    // 列表不带单页正文（mediumtext），编辑要走详情接口才拿得到 content
    await editRef.value?.getDetail(row.id)
}

const handleEditSuccess = () => {
    showEdit.value = false
    refreshPage()
}

// 后端会先拦「栏下有文章」和「栏下有子栏」，文案直接弹出来，前端不预先算
const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除栏目「${row.name}」？有文章的栏目需先把文章移走。`)
    await apiCmsCategoryDelete({ id: row.id })
    refreshPage()
}

const handleExpand = () => {
    isExpand = !isExpand
    toggleExpand(pager.lists, isExpand)
}

const toggleExpand = (children: any[], unfold = true) => {
    for (const key in children) {
        tableRef.value?.toggleRowExpansion(children[key], unfold)
        if (children[key].children) {
            toggleExpand(children[key].children!, unfold)
        }
    }
}

const loadOptions = async () => {
    const options = await apiCmsCategoryOptions()
    typeOptions.value = options?.type || []
    statusOptions.value = options?.status || []
}

onActivated(() => {
    refreshPage()
})

loadOptions()
refreshPage()
</script>
