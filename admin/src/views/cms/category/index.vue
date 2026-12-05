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
        <el-card class="!border-none mb-4" shadow="never">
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
                    <el-tooltip content="刷新" placement="top">
                        <el-button circle @click="refreshPage"><icon name="el-icon-RefreshRight" /></el-button>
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
                <el-table-column v-if="isColVisible('icon')" label="图标" width="70" align="center">
                    <template #default="{ row }">
                        <span v-if="row.icon" class="text-lg">{{ row.icon }}</span>
                        <span v-else class="text-tx-placeholder">-</span>
                    </template>
                </el-table-column>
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
                <el-table-column v-if="isColVisible('is_nav')" label="菜单" width="80" align="center">
                    <template #default="{ row }">
                        <!-- 行内直接切：控制该栏目是否出现在前台头部导航 -->
                        <el-switch
                            v-model="row.is_nav"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.category/update']"
                            @change="handleNavChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('visit')" label="访问" width="90" align="center">
                    <template #default="{ row }">
                        <!-- 后台直接跳该栏目在前台的页面，新窗口打开 -->
                        <a
                            v-if="row.front_path"
                            :href="row.front_path"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="user-sub-link"
                        >
                            访问
                        </a>
                        <span v-else class="text-tx-placeholder">-</span>
                    </template>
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

const tableRef = shallowRef<InstanceType<typeof ElTable>>()
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
let isExpand = false
const showEdit = ref(false)
const searchExpanded = ref(true)
const typeOptions = ref<DictOption[]>([])
const statusOptions = ref<DictOption[]>([])
const treeOptions = ref<any[]>([])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'name', label: '栏目名称', visible: true },
    { key: 'icon', label: '图标', visible: true },
    { key: 'type', label: '类型', visible: true },
    { key: 'image', label: '图片', visible: true },
    { key: 'sort', label: '排序', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'is_nav', label: '菜单', visible: true },
    { key: 'visit', label: '访问', visible: true },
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

// 头部菜单开关：和状态开关一样逐字段改，失败回滚到原值
const handleNavChange = async (row: any) => {
    try {
        await apiCmsCategoryUpdate({
            id: row.id,
            update_field: 'is_nav',
            update_value: row.is_nav
        })
    } catch {
        row.is_nav = row.is_nav === 1 ? 0 : 1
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
