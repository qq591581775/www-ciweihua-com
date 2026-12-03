<template>
    <el-drawer v-model="visible" title="协议版本记录" size="680px">
        <div class="flex flex-wrap gap-4 mb-4">
            <div class="flex-1 rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">版本总数</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.total }}</div>
            </div>
            <div class="flex-1 rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">已发布</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.published }}</div>
            </div>
            <div class="flex-1 rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">同意记录</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.agreed }}</div>
            </div>
        </div>

        <el-table v-loading="loading" :data="rows" border>
            <el-table-column label="版本" width="130" prop="version">
                <template #default="{ row }">
                    <span class="font-medium">{{ row.version }}</span>
                </template>
            </el-table-column>
            <el-table-column label="生效时间" width="170" prop="effective_time" />
            <el-table-column label="状态" width="90" align="center">
                <template #default="{ row }">
                    <el-tag :type="statusMeta(row.status).type" size="small">
                        {{ statusMeta(row.status).label }}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column label="同意数" width="90" align="center" prop="consent_count" />
            <el-table-column label="摘要" min-width="150" prop="summary" show-overflow-tooltip />
            <el-table-column label="操作" width="100" fixed="right">
                <template #default="{ row }">
                    <el-button type="primary" link @click="showContent(row)">查看正文</el-button>
                </template>
            </el-table-column>
        </el-table>

        <el-empty v-if="!loading && !rows.length" description="暂无版本记录" />

        <el-dialog v-model="contentVisible" :title="contentTitle" width="760px" append-to-body>
            <div class="agreement-version-content" v-html="content"></div>
        </el-dialog>
    </el-drawer>
</template>

<script lang="ts" setup name="cmsAgreementVersionDrawer">
import {
    apiCmsAgreementVersionDetail,
    apiCmsAgreementVersionLists,
    apiCmsAgreementVersionStat
} from '@/api/cms/agreement'

const visible = ref(false)
const loading = ref(false)
const categoryId = ref(0)
const rows = ref<any[]>([])
const stat = reactive({ total: 0, published: 0, agreed: 0 })
const contentVisible = ref(false)
const contentTitle = ref('')
const content = ref('')

const statusMeta = (status: number) => {
    if (status === 1) return { label: '已发布', type: 'success' }
    if (status === 2) return { label: '已归档', type: 'info' }
    return { label: '草稿', type: 'warning' }
}

const getData = async () => {
    if (!categoryId.value) return
    loading.value = true
    try {
        const [statRes, listRes] = await Promise.all([
            apiCmsAgreementVersionStat({ category_id: categoryId.value }),
            apiCmsAgreementVersionLists({ category_id: categoryId.value, page: 1, page_size: 50 })
        ])
        stat.total = statRes.total || 0
        stat.published = statRes.published || 0
        stat.agreed = statRes.agreed || 0
        rows.value = listRes.lists || []
    } finally {
        loading.value = false
    }
}

const showContent = async (row: any) => {
    const detail = await apiCmsAgreementVersionDetail({ id: row.id })
    contentTitle.value = `${detail.title || '协议'} · 版本 ${detail.version}`
    content.value = detail.content || ''
    contentVisible.value = true
}

const open = (row: any) => {
    categoryId.value = Number(row.id)
    visible.value = true
    rows.value = []
    getData()
}

defineExpose({ open })
</script>

<style scoped>
.agreement-version-content {
    max-height: 60vh;
    overflow-y: auto;
    line-height: 1.9;
    color: #334039;
    font-size: 14px;
}

.agreement-version-content img {
    max-width: 100%;
    height: auto;
}
</style>
