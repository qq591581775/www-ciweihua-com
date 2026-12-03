<template>
    <div>
        <el-card class="!border-none mb-4" shadow="never">
            <div class="flex flex-wrap">
                <div class="w-1/3" v-for="item in statCards" :key="item.key">
                    <div class="leading-10">{{ item.label }}</div>
                    <div class="text-6xl">{{ stat[item.key] ?? 0 }}</div>
                </div>
            </div>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="user-sub-search">
                <el-form class="mb-[-16px] user-sub-search-fields" :model="queryParams" :inline="true">
                    <el-form-item class="user-sub-search-item" label="协议名称">
                        <el-input
                            v-model="queryParams.name"
                            placeholder="请输入协议名称"
                            clearable
                            @keyup.enter="getLists"
                        />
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
                </el-form>
                <div class="user-sub-search-actions">
                    <el-button type="primary" @click="getLists">查询</el-button>
                    <el-button @click="resetParams">重置</el-button>
                </div>
            </div>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="flex items-center flex-nowrap shrink-0">
                    <el-tooltip content="刷新" placement="top">
                        <el-button type="info" @click="refreshPage">
                            <template #icon><icon name="el-icon-RefreshRight" /></template>
                        </el-button>
                    </el-tooltip>
                    <el-button v-perms="['cms.category/add']" type="primary" @click="handleAdd()">
                        <template #icon><icon name="el-icon-Plus" /></template>
                        新增协议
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
                <span class="text-sm text-tx-secondary">协议不进入资讯列表，前台使用无页头页脚的独立页面，适合注册协议、用户协议、隐私协议</span>
            </div>

            <el-table class="user-sub-table" v-loading="pager.loading" :data="pager.lists">
                <el-table-column label="协议名称" min-width="180" prop="name" show-overflow-tooltip>
                    <template #default="{ row }">
                        <div class="font-medium">{{ row.name }}</div>
                        <div v-if="row.description" class="mt-1 text-xs text-tx-secondary line-clamp-1">
                            {{ row.description }}
                        </div>
                    </template>
                </el-table-column>
                <el-table-column label="访问地址" min-width="160">
                    <template #default="{ row }">
                        <a
                            class="text-primary"
                            :href="`/web/agreement/${row.slug}`"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            /agreement/{{ row.slug }}
                        </a>
                    </template>
                </el-table-column>
                <el-table-column label="排序" width="90" prop="sort" align="center" />
                <el-table-column label="状态" width="100" align="center">
                    <template #default="{ row }">
                        <el-switch
                            v-model="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            @change="handleStatusChange(row)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="更新时间" width="180" prop="update_time" />
                <el-table-column label="操作" width="250" fixed="right">
                    <template #default="{ row }">
                        <el-button
                            v-perms="['cms.agreementVersion/lists']"
                            type="primary"
                            link
                            @click="handleVersion(row)"
                        >
                            版本
                        </el-button>
                        <el-button
                            v-perms="['cms.agreementConsent/lists']"
                            type="primary"
                            link
                            @click="handleConsent(row)"
                        >
                            同意记录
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
            :status-options="statusOptions"
            @success="handleEditSuccess"
            @close="showEdit = false"
        />
        <version-drawer v-if="showVersion" ref="versionRef" />
        <consent-drawer v-if="showConsent" ref="consentRef" />
    </div>
</template>

<script lang="ts" setup name="cmsAgreementLists">
import { CmsCategoryTypeEnum } from '@/enums/appEnums'
import { apiCmsSeoRebuild } from '@/api/cms/agreement'
import {
    apiCmsCategoryDelete,
    apiCmsCategoryLists,
    apiCmsCategoryOptions,
    apiCmsCategoryUpdate
} from '@/api/cms/category'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'
import ConsentDrawer from './consent.vue'
import EditPopup from './edit.vue'
import VersionDrawer from './version.vue'

const statCards = [
    { key: 'total', label: '协议总数' },
    { key: 'show', label: '显示中' },
    { key: 'hidden', label: '已隐藏' }
] as const
const stat = reactive<Record<string, number>>({})

interface DictOption {
    value: number
    label: string
    color: string
}

const showEdit = ref(false)
const editRef = shallowRef<InstanceType<typeof EditPopup>>()
const showVersion = ref(false)
const versionRef = shallowRef<InstanceType<typeof VersionDrawer>>()
const showConsent = ref(false)
const consentRef = shallowRef<InstanceType<typeof ConsentDrawer>>()
const rebuildLoading = ref(false)
const statusOptions = ref<DictOption[]>([])

// type=agreement 固定为协议：列表接口命中后只返回协议行，不混入普通栏目
const queryParams = reactive({
    name: '',
    type: CmsCategoryTypeEnum.AGREEMENT,
    status: '' as string | number
})

const { pager, getLists, resetParams } = usePaging({
    fetchFun: apiCmsCategoryLists,
    params: queryParams
})

const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')

const refreshStat = async () => {
    const rows = (pager.lists || []) as any[]
    const flatten: any[] = []
    const walk = (items: any[]) => {
        items.forEach((item) => {
            flatten.push(item)
            if (item.children?.length) walk(item.children)
        })
    }
    walk(rows)
    stat.total = flatten.length
    stat.show = flatten.filter((item) => Number(item.status) === 1).length
    stat.hidden = stat.total - stat.show
}

const refreshPage = async () => {
    await getLists()
    refreshStat()
}

const handleStatusChange = async (row: any) => {
    try {
        await apiCmsCategoryUpdate({
            id: row.id,
            update_field: 'status',
            update_value: row.status
        })
        refreshStat()
    } catch {
        row.status = row.status === 1 ? 0 : 1
    }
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
    await editRef.value?.getDetail(row.id)
}

const handleVersion = async (row: any) => {
    showVersion.value = true
    await nextTick()
    versionRef.value?.open(row)
}

const handleConsent = async (row: any) => {
    showConsent.value = true
    await nextTick()
    consentRef.value?.open(row)
}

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

const handleEditSuccess = () => {
    showEdit.value = false
    refreshPage()
}

const handleDelete = async (row: any) => {
    await feedback.confirm(`确定删除协议「${row.name}」？`)
    await apiCmsCategoryDelete({ id: row.id })
    refreshPage()
}

const loadOptions = async () => {
    const options = await apiCmsCategoryOptions()
    statusOptions.value = options?.status || []
}

onActivated(() => {
    refreshPage()
})

loadOptions()
refreshPage()
</script>
