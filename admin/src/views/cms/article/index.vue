<template>
    <div>
        <el-card class="!border-none mb-4" shadow="never">
            <div class="flex flex-wrap">
                <div class="w-1/2 md:w-1/3 xl:w-1/6" v-for="item in statCards" :key="item.key">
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
                    <el-form-item class="user-sub-search-item" label="标题">
                        <el-input
                            v-model="queryParams.title"
                            placeholder="请输入文章标题"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="栏目">
                        <!-- 选父栏目会连它下面的子栏目一起筛（后端展开子树），隐藏栏目置灰但看得见 -->
                        <el-tree-select
                            v-model="queryParams.cid"
                            :data="cidOptions"
                            node-key="id"
                            :props="{ label: 'name', disabled: 'disabled' }"
                            :default-expand-all="true"
                            check-strictly
                            placeholder="全部"
                            clearable
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="作者">
                        <el-input
                            v-model="queryParams.author"
                            placeholder="请输入作者"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item class="user-sub-search-item" label="状态">
                        <!-- 取值、文案与配色档位都来自后端 CmsArticleStatusEnum（cms.article/options） -->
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
                            placeholder="请输入文章ID"
                            clearable
                            @keyup.enter="resetPage"
                        />
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="是否置顶">
                        <el-select v-model="queryParams.is_top" placeholder="全部" clearable>
                            <el-option
                                v-for="item in yesNoOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="是否推荐">
                        <el-select v-model="queryParams.is_recommend" placeholder="全部" clearable>
                            <el-option
                                v-for="item in yesNoOptions"
                                :key="item.value"
                                :label="item.label"
                                :value="item.value"
                            />
                        </el-select>
                    </el-form-item>
                    <el-form-item v-show="searchExpanded" class="user-sub-search-item" label="发布时间">
                        <daterange-picker
                            v-model:startTime="queryParams.publish_time_start"
                            v-model:endTime="queryParams.publish_time_end"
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
                    <el-button v-perms="['cms.article/add']" type="primary" @click="handleAdd">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增文章
                    </el-button>
                    <el-button
                        v-perms="['cms.seo/rebuild']"
                        :loading="rebuildLoading"
                        @click="handleRebuildSeo"
                    >
                        <template #icon><icon name="el-icon-Refresh" /></template>
                        重建 SEO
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
                        :fetch-fun="apiCmsArticleLists"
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
                                    v-for="col in columnOptions"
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
                    v-if="isColVisible('title')"
                    label="标题"
                    min-width="240"
                    fixed="left"
                    prop="title"
                    sortable="custom"
                >
                    <template #default="{ row }">
                        <div class="flex items-center gap-2 min-w-0">
                            <el-image
                                v-if="row.image_desc"
                                :src="row.image_desc"
                                :preview-src-list="[row.image_desc]"
                                fit="cover"
                                class="w-[40px] h-[28px] shrink-0 rounded"
                            />
                            <span class="truncate">{{ row.title }}</span>
                            <el-tag v-if="1 === Number(row.is_top)" type="danger" size="small" effect="plain">
                                顶
                            </el-tag>
                            <el-tag v-if="1 === Number(row.is_recommend)" type="warning" size="small" effect="plain">
                                荐
                            </el-tag>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('category_name')"
                    label="栏目"
                    width="120"
                    prop="category_name"
                    show-overflow-tooltip
                >
                    <template #default="{ row }">{{ row.category_name || '-' }}</template>
                </el-table-column>
                <el-table-column v-if="isColVisible('status')" label="状态" width="100">
                    <template #default="{ row }">
                        <el-tag :type="row.status_color" size="small" effect="plain">
                            {{ row.status_desc }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('is_top')" label="置顶" width="70" align="center">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_top"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.article/update']"
                            @change="handleFieldChange(row, 'is_top')"
                        />
                    </template>
                </el-table-column>
                <el-table-column v-if="isColVisible('is_recommend')" label="推荐" width="70" align="center">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.is_recommend"
                            :active-value="1"
                            :inactive-value="0"
                            v-perms="['cms.article/update']"
                            @change="handleFieldChange(row, 'is_recommend')"
                        />
                    </template>
                </el-table-column>
                <!-- 开关管「能不能评」，下面的数字是「已通过几条」：同一栏上下摆，免得为一个个开关多占一栏 -->
                <el-table-column
                    v-if="isColVisible('comment')"
                    label="评论"
                    width="100"
                    class-name="user-sub-stack-col"
                >
                    <template #default="{ row }">
                        <div class="user-sub-cell-stack">
                            <div>
                                <el-switch
                                    v-model="row.is_comment"
                                    :active-value="1"
                                    :inactive-value="0"
                                    v-perms="['cms.article/update']"
                                    @change="handleFieldChange(row, 'is_comment')"
                                />
                            </div>
                            <div :class="row.comment_count > 0 ? 'text-tx-primary' : 'text-tx-placeholder'">
                                {{ row.comment_count }} 条
                            </div>
                        </div>
                    </template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('click_count')"
                    label="浏览"
                    width="90"
                    align="right"
                    prop="click_virtual"
                    sortable="custom"
                >
                    <template #default="{ row }">{{ row.click_count }}</template>
                </el-table-column>
                <el-table-column
                    v-if="isColVisible('publish_time')"
                    label="发布时间"
                    width="170"
                    prop="publish_time"
                    sortable="custom"
                >
                    <template #default="{ row }">{{ row.publish_time || '-' }}</template>
                </el-table-column>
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
                <el-table-column label="操作" width="170" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.article/edit']"
                            type="primary"
                            link
                            @click="handleEdit(row)"
                        >
                            编辑
                        </el-button>
                        <el-button
                            v-if="1 !== Number(row.status)"
                            v-perms="['cms.article/update']"
                            type="success"
                            link
                            @click="handlePublish(row)"
                        >
                            发布
                        </el-button>
                        <el-button
                            v-perms="['cms.article/delete']"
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
            :tree="cidOptions"
            :status-options="statusOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
    </div>
</template>
<script lang="ts" setup name="cmsArticleLists">
import {
    apiCmsArticleDelete,
    apiCmsArticleLists,
    apiCmsArticleOptions,
    apiCmsArticleStat,
    apiCmsArticleUpdate
} from '@/api/cms/article'
import { apiCmsSeoRebuild } from '@/api/cms/agreement'
import { apiCmsCategoryTree } from '@/api/cms/category'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import EditPopup from './edit.vue'

type TableSize = 'large' | 'default' | 'small'

const COLUMN_STORE_KEY = 'cms-article-columns-v1'
const SIZE_STORE_KEY = 'cms-article-table-size'
const NOTICE_STORE_KEY = 'cms-article-notice'

// 顶部汇总走 cms.article/stat，不受下面的筛选影响（列表页规范：统计与列表分离）
const statCards = [
    { key: 'total', label: '文章总数' },
    { key: 'published', label: '已发布' },
    { key: 'draft', label: '草稿' },
    { key: 'scheduled', label: '定时发布' },
    { key: 'top', label: '置顶' },
    { key: 'recommend', label: '推荐' }
] as const
const stat = reactive<Record<string, number>>({})

interface DictOption {
    value: number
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

const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showSearch = ref(true)
const showEdit = ref(false)
const searchExpanded = ref(false)
const statusOptions = ref<DictOption[]>([])
const yesNoOptions = ref<DictOption[]>([])
const treeOptions = ref<any[]>([])
const tableSize = ref<TableSize>('default')
const columnOptions = ref([
    { key: 'id', label: 'ID', visible: true },
    { key: 'title', label: '标题', visible: true },
    { key: 'category_name', label: '栏目', visible: true },
    { key: 'status', label: '状态', visible: true },
    { key: 'is_top', label: '置顶', visible: true },
    { key: 'is_recommend', label: '推荐', visible: true },
    { key: 'comment', label: '评论开关 / 条数', visible: true },
    { key: 'click_count', label: '浏览', visible: true },
    { key: 'publish_time', label: '发布时间', visible: true },
    { key: 'times', label: '创建时间 / 更新时间', visible: true }
])

const isColVisible = (key: string) => {
    return columnOptions.value.find((col) => col.key === key)?.visible !== false
}

// 栏目树：隐藏栏目置灰（文章可能正挂在后来隐藏的栏目上，选不了但得看得见它是哪一栏）
const cidOptions = computed(() => markHidden(treeOptions.value))

const markHidden = (nodes: any[]): any[] =>
    nodes.map((node) => ({
        ...node,
        disabled: 0 === Number(node.status),
        children: markHidden(node.children || [])
    }))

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
    cid: '' as string | number,
    title: '',
    author: '',
    status: '' as string | number,
    is_top: '' as string | number,
    is_recommend: '' as string | number,
    publish_time_start: '',
    publish_time_end: '',
    create_time_start: '',
    create_time_end: '',
    update_time_start: '',
    update_time_end: '',
    sort_field: 'id',
    sort_order: 'desc'
})

const rebuildLoading = ref(false)

const handleRebuildSeo = async () => {
    rebuildLoading.value = true
    try {
        const result = await apiCmsSeoRebuild()
        feedback.msgSuccess(
            `已重建：文章 ${result.articles}、单页 ${result.pages}、协议 ${result.agreements}、sitemap ${result.sitemap} 条`
        )
    } finally {
        rebuildLoading.value = false
    }
}

const { pager, getLists, resetPage, resetParams } = usePaging({
    fetchFun: apiCmsArticleLists,
    params: queryParams
})

const getStat = async () => {
    Object.assign(stat, await apiCmsArticleStat())
}

const getTree = async () => {
    treeOptions.value = (await apiCmsCategoryTree()) || []
}

// 列表与汇总同源，任何改动后两个都要刷，否则卡片数字和表格对不上
const refreshPage = () => {
    getLists()
    getStat()
    getTree()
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
    // 列表不带正文（mediumtext），编辑要走详情接口才拿得到 content
    await editRef.value?.getDetail(row.id)
}

const handleEditSuccess = () => {
    showEdit.value = false
    refreshPage()
}

// 行内开关：后端按 update_field 逐列改，只发这一列，不连带盖掉别处的并发修改
const handleFieldChange = async (row: any, field: string) => {
    const before = row[field]
    try {
        await apiCmsArticleUpdate({ id: row.id, update_field: field, update_value: before })
        getStat()
    } catch {
        row[field] = 1 === Number(before) ? 0 : 1
    }
}

const handlePublish = async (row: any) => {
    await feedback.confirm(`确定立即发布文章「${row.title}」？发布时间会更新为当前时间。`)
    await apiCmsArticleUpdate({ id: row.id, update_field: 'status', update_value: 1, publish_now: 1 })
    refreshPage()
}

// 删文章是物理删除，评论不级联删除，前台按文章是否在册过滤
const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除文章「${row.title}」？`)
    await apiCmsArticleDelete({ id: row.id })
    refreshPage()
}

const loadOptions = async () => {
    const options = await apiCmsArticleOptions()
    statusOptions.value = options?.status || []
    yesNoOptions.value = options?.yes_no || []
}

onActivated(() => {
    refreshPage()
})

loadOptions()
refreshPage()
</script>
