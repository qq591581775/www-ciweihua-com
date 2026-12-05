<template>
    <div>
        <el-card class="!border-none mb-3" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true" label-width="100px">
                    <el-form-item class="user-sub-search-item" label="菜单名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入菜单名称"
                            clearable
                            @keyup.enter="applyFilter"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="类型">
                        <!-- 取值与文案来自后端 AdminMenuTypeEnum（menu/options） -->
                        <el-select v-model="queryParams.type" placeholder="全部" clearable>
                            <el-option v-for="item in typeOptions" :key="item.value" :label="item.label" :value="item.value" />
                        </el-select>
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="页面路径">
                        <el-input
                            v-model="queryParams.url"
                            placeholder="如 cms/article"
                            clearable
                            @keyup.enter="applyFilter"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="接口权限">
                        <el-input
                            v-model="queryParams.perms"
                            placeholder="如 cms.article/lists"
                            clearable
                            @keyup.enter="applyFilter"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="更新时间">
                        <daterange-picker
                            v-model:startTime="queryParams.update_time_start"
                            v-model:endTime="queryParams.update_time_end"
                        />
                    </el-form-item>
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="applyFilter">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </div>
            </div>
        </el-card>
        <el-card class="!border-none" shadow="never" :class="{ 'table-fullscreen': appStore.mainFullscreen }">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="user-sub-toolbar-left flex items-center flex-nowrap shrink-0">
                    <el-button v-perms="['menu/add']" type="primary" @click="handleAdd()">新增</el-button>
                    <el-button @click="handleExpand">展开/折叠</el-button>
                </div>
                <list-toolbar
                    @refresh="getLists"
                    v-model:show-search="showSearch"
                    v-model:density="tableSize"
                    :column-options="visibleColumnOptions"
                    :export-fetch-fun="apiMenuLists"
                    :export-params="queryParams"
                    :export-page-size="pager.size"
                />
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
                    label="菜单名称"
                    min-width="200"
                    fixed="left"
                    prop="name"
                    show-overflow-tooltip
                />
                <el-table-column v-if="isColVisible('type')" label="类型" width="90" prop="type">
                    <template #default="{ row }">
                        <el-tag :type="tagType(row.type_color)" size="small">{{ row.type_desc || '-' }}</el-tag>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('icon')" label="图标" width="80" prop="icon" align="center">
                    <template #default="{ row }">
                        <div class="flex justify-center" v-if="row.icon">
                            <icon :name="row.icon" :size="20" />
                        </div>
                        <span v-else>-</span>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('url')"
                    label="页面路径"
                    min-width="170"
                    prop="url"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.url || '-' }}</template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('perms')"
                    label="接口权限"
                    min-width="170"
                    prop="perms"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.perms || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('sort')" label="排序" width="80" prop="sort" />
                <el-table-column
                    v-if="isColVisible('update_time')"
                    label="更新时间"
                    min-width="170"
                    prop="update_time"
                />
                <el-table-column label="操作" width="200" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-if="row.type !== MenuEnum.BUTTON"
                            v-perms="['menu/add']"
                            type="primary"
                            link
                            @click="handleAdd(row.id)"
                        >
                            新增子项
                        </el-button>
                        <el-button v-perms="['menu/edit']" type="primary" link @click="handleEdit(row)">
                            编辑
                        </el-button>
                        <el-button v-perms="['menu/delete']" type="danger" link @click="handleDelete(row.id)">
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>
        <edit-popup v-if="showEdit" ref="editRef" @success="getLists" @close="showEdit = false" />
    </div>
</template>
<script lang="ts" setup name="permission-menu">
import { useTablePreference } from '@/hooks/useTablePreference'
import { tagType } from '@/utils/util'
import {
    MENU_COLUMN_STORE_KEY as COLUMN_STORE_KEY,
    MENU_SIZE_STORE_KEY as SIZE_STORE_KEY
} from '@/config/storageKeys'
import { apiMenuDelete, apiMenuLists, apiMenuOptions } from '@/api/admin/menu'
import { MenuEnum } from '@/enums/appEnums'
import { usePaging } from '@/hooks/usePaging'
import useAppStore from '@/stores/modules/app'
import feedback from '@/utils/feedback'

import EditPopup from './menu-edit.vue'

type TreeTableRef = { toggleRowExpansion: (row: any, expanded?: boolean) => void }

// 表格区域全屏状态（list-toolbar 全屏按钮切换，作用于本页表格卡片）
const appStore = useAppStore()

const tableRef = shallowRef<TreeTableRef>()
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
let isExpand = false
const showEdit = ref(false)
const showSearch = ref(true)

// 类型下拉：取值与文案来自后端枚举字典（AdminMenuTypeEnum）
interface DictOption {
    value: string | number
    label: string
    color: string
}
const typeOptions = ref<DictOption[]>([])

// 整表一次取回再转成树：本页有筛选、没有分页，也不做表头排序
const queryParams = reactive({
    name: '',
    type: '',
    url: '',
    perms: '',
    keyword: '',
    update_time_start: '',
    update_time_end: ''
})

const { pager, getLists, resetParams } = usePaging({
    fetchFun: apiMenuLists,
    params: queryParams
})

// 命中的子项埋在父级下，折叠着的树看着像没查到，所以筛完自动全部展开
const applyFilter = async () => {
    await getLists()
    await nextTick()
    isExpand = true
    toggleExpand(pager.lists, true)
}

const { tableSize, columnOptions } = useTablePreference(
    COLUMN_STORE_KEY,
    SIZE_STORE_KEY,
    [
    { key: 'name', label: '菜单名称', visible: true },
    { key: 'type', label: '类型', visible: true },
    { key: 'icon', label: '图标', visible: true },
    { key: 'url', label: '页面路径', visible: true },
    { key: 'perms', label: '接口权限', visible: true },
    { key: 'sort', label: '排序', visible: true },
    { key: 'update_time', label: '更新时间', visible: true }
    ]
)
const isColVisible = (key: string) => columnOptions.value.find((col) => col.key === key)?.visible !== false
const visibleColumnOptions = computed(() => columnOptions.value.filter((col) => col.key !== 'name'))





const handleAdd = async (id?: number) => {
    showEdit.value = true
    await nextTick()
    if (id) {
        editRef.value?.setFormData({
            pid: id
        })
    }
    editRef.value?.open('add')
}

const handleEdit = async (data: any) => {
    showEdit.value = true
    await nextTick()
    editRef.value?.open('edit')
    editRef.value?.getDetail(data)
}

const handleDelete = async (id: number) => {
    await feedback.confirm('删除菜单会同时解除该菜单与角色的授权关系，确定继续？')
    await apiMenuDelete({ id })
    getLists()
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

const getOptions = async () => {
    const data = await apiMenuOptions()
    typeOptions.value = data?.type || []
}

// 组件在 keep-alive 内：首次挂载也会触发 onActivated，所以只在这里加载，避免 setup 兜底造成重复请求
onActivated(() => {
    getLists()
})
getOptions()
</script>
