<!-- 系统 > 消息队列 > 任务管理 -->
<template>
    <div>
        <el-card class="!border-none mb-3" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="flex items-center flex-nowrap shrink-0">
                    <el-button v-perms="['maint.queueStat/push']" type="primary" @click="handlePush">投递任务</el-button>
                    <el-button @click="getLists">刷新</el-button>
                </div>
                <el-input
                    v-model="queryParams.queue"
                    placeholder="按队列名搜索"
                    clearable
                    style="width: 220px"
                    @keyup.enter="resetPage"
                    @clear="resetPage"
                />
            </div>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <el-table class="user-sub-table" v-loading="pager.loading" :data="pager.lists">
                <el-table-column prop="id" label="ID" width="90" />
                <el-table-column prop="queue" label="队列" min-width="120" />
                <el-table-column label="负载" min-width="200">
                    <template #default="{ row }">
                        <span class="break-all text-gray-500">{{ payloadText(row.payload_arr) }}</span>
                    </template>
                </el-table-column>
                <el-table-column prop="status_desc" label="状态" width="100" />
                <el-table-column prop="retry_count" label="重试" width="80" />
                <el-table-column prop="max_retry" label="最大重试" width="100" />
                <el-table-column prop="available_at" label="可执行时间" width="180" />
                <el-table-column prop="error" label="错误" min-width="160" show-overflow-tooltip />
                <el-table-column prop="create_time" label="创建时间" width="180" />
                <el-table-column label="操作" width="120" fixed="right">
                    <template #default="{ row }">
                        <el-button link type="primary" @click="handleDetail(row)">详情</el-button>
                        <el-button v-perms="['maint.queue/delete']" link type="danger" @click="handleDelete(row)">
                            删除
                        </el-button>
                    </template>
                </el-table-column>
            </el-table>

            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>

        <!-- 投递任务弹窗 -->
        <el-dialog v-model="pushDialog.visible" title="投递任务" width="520px" destroy-on-close>
            <el-form ref="pushFormRef" :model="pushDialog.form" label-width="90px">
                <el-form-item label="命名任务">
                    <el-select v-model="pushDialog.form.job" class="w-full" clearable placeholder="不选则按队列名回退处理器">
                        <el-option v-for="(label, name) in jobOptions" :key="name" :label="label" :value="name" />
                    </el-select>
                </el-form-item>
                <el-form-item label="队列">
                    <el-input v-model="pushDialog.form.queue" placeholder="default / orders / …" />
                </el-form-item>
                <el-form-item label="延迟(秒)">
                    <el-input-number v-model="pushDialog.form.delay" :min="0" :max="86400" />
                </el-form-item>
                <el-form-item label="负载(JSON)">
                    <el-input
                        v-model="pushDialog.form.payload"
                        type="textarea"
                        :rows="5"
                        placeholder='{"type":"order.created","order_id":1001}'
                    />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="pushDialog.visible = false">取消</el-button>
                <el-button type="primary" :loading="pushDialog.loading" @click="handlePushSubmit">确定</el-button>
            </template>
        </el-dialog>

        <!-- 详情弹窗 -->
        <el-dialog v-model="detailDialog.visible" title="任务详情" width="560px" destroy-on-close>
            <el-descriptions v-if="detailDialog.row" :column="1" border>
                <el-descriptions-item label="ID">{{ detailDialog.row.id }}</el-descriptions-item>
                <el-descriptions-item label="队列">{{ detailDialog.row.queue }}</el-descriptions-item>
                <el-descriptions-item label="状态">{{ detailDialog.row.status_desc }}</el-descriptions-item>
                <el-descriptions-item label="重试">{{ detailDialog.row.retry_count }} / {{ detailDialog.row.max_retry }}</el-descriptions-item>
                <el-descriptions-item label="可执行时间">{{ detailDialog.row.available_at }}</el-descriptions-item>
                <el-descriptions-item label="负载">
                    <pre class="whitespace-pre-wrap break-all m-0">{{ JSON.stringify(detailDialog.row.payload_arr, null, 2) }}</pre>
                </el-descriptions-item>
                <el-descriptions-item v-if="detailDialog.row.error" label="错误">{{ detailDialog.row.error }}</el-descriptions-item>
                <el-descriptions-item label="创建时间">{{ detailDialog.row.create_time }}</el-descriptions-item>
                <el-descriptions-item label="更新时间">{{ detailDialog.row.update_time }}</el-descriptions-item>
            </el-descriptions>
        </el-dialog>
    </div>
</template>

<script lang="ts" setup name="adminQueueTask">
import { reactive } from 'vue'

import { apiQueueOptions, apiQueuePush } from '@/api/maint/queueStat'
import { apiQueueTaskDelete, apiQueueTaskDetail, apiQueueTaskLists } from '@/api/maint/queue'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

interface TaskRow {
    id: number
    queue: string
    payload_arr: Record<string, any>
    status: number
    status_desc: string
    retry_count: number
    max_retry: number
    available_at: string
    error: string
    create_time: string
    update_time: string
}

const queryParams = reactive({
    queue: ''
})
const jobOptions = ref<Record<string, string>>({})

const { pager, getLists, resetPage } = usePaging({
    fetchFun: apiQueueTaskLists,
    params: queryParams,
    immediate: true
})

function payloadText(payload: Record<string, any>): string {
    if (!payload || Object.keys(payload).length === 0) {
        return '（空）'
    }
    const text = JSON.stringify(payload)
    return text.length > 80 ? text.slice(0, 80) + '…' : text
}

// ---- 投递 ----
const pushFormRef = ref()
const pushDialog = reactive({
    visible: false,
    loading: false,
    form: {
        queue: 'default',
        job: '',
        delay: 0,
        payload: '{"mobile":"13800000000","scene":"login"}'
    }
})

async function handlePush() {
    jobOptions.value = await apiQueueOptions()
    pushDialog.visible = true
}

async function handlePushSubmit() {
    await pushFormRef.value?.validate?.()
    pushDialog.loading = true
    try {
        await apiQueuePush({
            queue: pushDialog.form.queue,
            job: pushDialog.form.job,
            delay: pushDialog.form.delay,
            payload: pushDialog.form.payload
        })
        feedback.msgSuccess('投递成功')
        pushDialog.visible = false
        getLists()
    } catch {
        // 错误已由宿主 request 统一提示
    } finally {
        pushDialog.loading = false
    }
}

// ---- 详情 ----
const detailDialog = reactive({
    visible: false,
    row: null as TaskRow | null
})

async function handleDetail(row: Record<string, any>) {
    const data = await apiQueueTaskDetail({ id: row.id })
    detailDialog.row = data
    detailDialog.visible = true
}

// ---- 删除 ----
async function handleDelete(row: Record<string, any>) {
    try {
        await feedback.confirm(`确定删除任务 #${row.id}？`)
    } catch {
        return
    }
    await apiQueueTaskDelete({ id: row.id })
    feedback.msgSuccess('删除成功')
    getLists()
}
</script>
