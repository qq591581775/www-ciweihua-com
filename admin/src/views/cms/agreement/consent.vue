<template>
    <el-drawer v-model="visible" title="协议同意记录" size="920px">
        <div class="flex flex-wrap gap-3 mb-4">
            <div class="flex-1 min-w-[110px] rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">总记录</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.total }}</div>
            </div>
            <div class="flex-1 min-w-[110px] rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">今日新增</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.today }}</div>
            </div>
            <div class="flex-1 min-w-[110px] rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">去重用户</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.users }}</div>
            </div>
            <div class="flex-1 min-w-[110px] rounded-lg bg-[#f7f9f7] px-4 py-3">
                <div class="text-xs text-tx-secondary">涉及版本</div>
                <div class="mt-1 text-2xl font-medium">{{ stat.versions }}</div>
            </div>
        </div>

        <div class="flex items-center justify-between mb-3">
            <el-select v-model="scene" placeholder="全部场景" clearable class="!w-[150px]" @change="reload">
                <el-option label="注册同意" value="register" />
                <el-option label="阅读同意" value="view" />
            </el-select>
            <el-button type="info" @click="reload">
                <template #icon><icon name="el-icon-RefreshRight" /></template>
                刷新
            </el-button>
        </div>

        <el-table v-loading="loading" :data="rows" border>
            <el-table-column label="用户" width="130" prop="user_label" show-overflow-tooltip />
            <el-table-column label="协议" width="120" prop="agreement_name" show-overflow-tooltip />
            <el-table-column label="版本" width="130" prop="version" show-overflow-tooltip />
            <el-table-column label="场景" width="90" align="center">
                <template #default="{ row }">
                    <el-tag :type="row.scene === 'register' ? 'success' : 'info'" size="small">
                        {{ row.scene === 'register' ? '注册' : '阅读' }}
                    </el-tag>
                </template>
            </el-table-column>
            <el-table-column label="终端" width="70" align="center" prop="terminal" />
            <el-table-column label="IP" width="120" prop="ip" />
            <el-table-column label="同意时间" width="150" prop="create_time" />
        </el-table>

        <el-empty v-if="!loading && !rows.length" description="暂无同意记录" />

        <div class="mt-4 flex justify-end" v-if="total > size">
            <el-pagination
                v-model:current-page="page"
                v-model:page-size="size"
                :total="total"
                :page-sizes="[10, 20, 50]"
                layout="total, sizes, prev, pager, next"
                small
                @current-change="getData"
                @size-change="reload"
            />
        </div>
    </el-drawer>
</template>

<script lang="ts" setup name="cmsAgreementConsentDrawer">
import { apiCmsAgreementConsentLists, apiCmsAgreementConsentStat } from '@/api/cms/agreement'

const visible = ref(false)
const loading = ref(false)
const categoryId = ref(0)
const scene = ref('')
const rows = ref<any[]>([])
const total = ref(0)
const page = ref(1)
const size = ref(10)
const stat = reactive({ total: 0, today: 0, users: 0, versions: 0 })

const getData = async () => {
    if (!categoryId.value) return
    loading.value = true
    try {
        const [statRes, listRes] = await Promise.all([
            apiCmsAgreementConsentStat({ category_id: categoryId.value }),
            apiCmsAgreementConsentLists({
                category_id: categoryId.value,
                scene: scene.value,
                page: page.value,
                page_size: size.value
            })
        ])
        stat.total = statRes.total || 0
        stat.today = statRes.today || 0
        stat.users = statRes.users || 0
        stat.versions = statRes.versions || 0
        rows.value = listRes.lists || []
        total.value = Number(listRes.count || 0)
    } finally {
        loading.value = false
    }
}

const reload = () => {
    page.value = 1
    getData()
}

const open = (row: any) => {
    categoryId.value = Number(row.id)
    page.value = 1
    scene.value = ''
    visible.value = true
    rows.value = []
    getData()
}

defineExpose({ open })
</script>
