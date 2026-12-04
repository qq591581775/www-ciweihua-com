<!-- 消息队列 > 任务调度 > 计划任务 -->
<template>
    <div>
        <el-card class="!border-none mb-3" shadow="never">
            <div class="flex items-center justify-between mb-4 gap-3">
                <div class="flex items-center flex-nowrap shrink-0">
                    <el-button v-perms="['maint.cron/add']" type="primary" @click="openEdit()">新增计划任务</el-button>
                    <el-button @click="getLists">刷新</el-button>
                </div>
                <div class="flex items-center gap-2">
                    <el-input
                        v-model="queryParams.name"
                        placeholder="任务名称"
                        clearable
                        style="width: 200px"
                        @keyup.enter="resetPage"
                        @clear="resetPage"
                    />
                    <el-select
                        v-model="queryParams.status"
                        placeholder="全部状态"
                        clearable
                        style="width: 120px"
                        @change="resetPage"
                    >
                        <el-option label="启用" :value="1" />
                        <el-option label="停用" :value="0" />
                    </el-select>
                </div>
            </div>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <el-table class="user-sub-table" v-loading="pager.loading" :data="pager.lists">
                <el-table-column prop="id" label="ID" width="70" />
                <el-table-column prop="name" label="任务名称" min-width="150" show-overflow-tooltip />
                <el-table-column prop="handler" label="处理器" min-width="130" />
                <el-table-column prop="cron" label="Cron" width="130" />
                <el-table-column label="状态" width="90">
                    <template #default="{ row }">
                        <el-switch
                            :model-value="row.status"
                            :active-value="1"
                            :inactive-value="0"
                            @change="(val: number) => handleToggle(row, val)"
                        />
                    </template>
                </el-table-column>
                <el-table-column label="上次结果" width="110">
                    <template #default="{ row }">
                        <el-tag :type="2 === row.last_status ? 'danger' : 1 === row.last_status ? 'success' : 'info'" size="small">
                            {{ row.last_status_desc }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column label="上次执行" width="170">
                    <template #default="{ row }">{{ formatUnix(row.last_run_at) }}</template>
                </el-table-column>
                <el-table-column label="下次执行" width="170">
                    <template #default="{ row }">{{ formatUnix(row.next_run_at) }}</template>
                </el-table-column>
                <el-table-column prop="run_count" label="执行次数" width="90" />
                <el-table-column label="操作" width="210" fixed="right">
                    <template #default="{ row }">
                        <el-button v-perms="['maint.cron/runNow']" link type="primary" @click="handleRun(row)">执行</el-button>
                        <el-button v-perms="['maint.cron/logs']" link type="primary" @click="openLogs(row)">日志</el-button>
                        <el-button v-perms="['maint.cron/edit']" link type="primary" @click="openEdit(row)">编辑</el-button>
                        <el-button v-perms="['maint.cron/delete']" link type="danger" @click="handleDelete(row)">删除</el-button>
                    </template>
                </el-table-column>
            </el-table>

            <div class="flex justify-end mt-4">
                <pagination v-model="pager" @change="getLists" />
            </div>
        </el-card>

        <el-dialog v-model="editDialog.visible" :title="editDialog.id ? '编辑计划任务' : '新增计划任务'" width="560px" destroy-on-close>
            <el-form ref="editFormRef" :model="editDialog.form" label-width="100px">
                <el-form-item label="任务名称" prop="name" :rules="[{ required: true, message: '请输入任务名称', trigger: 'blur' }]">
                    <el-input v-model="editDialog.form.name" placeholder="例如：清理历史队列" maxlength="100" />
                </el-form-item>
                <el-form-item label="处理器" prop="handler" :rules="[{ required: true, message: '请选择处理器', trigger: 'change' }]">
                    <el-select v-model="editDialog.form.handler" class="w-full" placeholder="选择已注册的任务处理器">
                        <el-option v-for="(label, name) in handlerOptions" :key="name" :label="label" :value="name" />
                    </el-select>
                </el-form-item>
                <el-form-item
                    label="Cron 表达式"
                    prop="cron"
                    :rules="[{ required: true, message: '请输入 Cron 表达式', trigger: 'blur' }]"
                >
                    <el-input v-model="editDialog.form.cron" placeholder="*/5 * * * *" />
                    <div class="form-tips">5 段：分 时 日 月 周，例如每 5 分钟 `*/5 * * * *`，每天 3 点 `0 3 * * *`</div>
                </el-form-item>
                <el-form-item label="参数(JSON)">
                    <el-input v-model="editDialog.form.params" type="textarea" :rows="4" placeholder='{"days": 7}' />
                </el-form-item>
                <el-form-item label="状态">
                    <el-switch v-model="editDialog.form.status" :active-value="1" :inactive-value="0" />
                </el-form-item>
            </el-form>
            <template #footer>
                <el-button @click="editDialog.visible = false">取消</el-button>
                <el-button type="primary" :loading="editDialog.loading" @click="handleSubmit">保存</el-button>
            </template>
        </el-dialog>

        <el-drawer v-model="logDrawer.visible" :title="'执行日志 · ' + logDrawer.name" size="620px">
            <el-table v-loading="logDrawer.loading" :data="logDrawer.lists" size="small">
                <el-table-column prop="id" label="ID" width="70" />
                <el-table-column prop="status_desc" label="结果" width="90" />
                <el-table-column prop="output" label="输出" min-width="220" show-overflow-tooltip />
                <el-table-column label="耗时" width="90">
                    <template #default="{ row }">{{ row.duration }} ms</template>
                </el-table-column>
                <el-table-column prop="create_time" label="执行时间" width="170" />
            </el-table>
            <div class="flex justify-end mt-4">
                <pagination v-model="logDrawer.pager" @change="getLogs" />
            </div>
        </el-drawer>
    </div>
</template>

<script lang="ts" setup name="adminCronTask">
import { reactive, ref } from 'vue'
import {
    apiCronTaskAdd,
    apiCronTaskDelete,
    apiCronTaskEdit,
    apiCronTaskLogs,
    apiCronTaskLists,
    apiCronTaskOptions,
    apiCronTaskRunNow,
    apiCronTaskUpdate
} from '@/api/maint/cron'
import { usePaging } from '@/hooks/usePaging'
import feedback from '@/utils/feedback'

const queryParams = reactive({ name: '', status: undefined as number | undefined })
const handlerOptions = ref<Record<string, string>>({})

const { pager, getLists, resetPage } = usePaging({
    fetchFun: apiCronTaskLists,
    params: queryParams,
    immediate: true
})

const formatUnix = (value: number) => {
    if (!value) {
        return '—'
    }
    const date = new Date(value * 1000)
    const pad = (n: number) => String(n).padStart(2, '0')
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
}

const loadOptions = async () => {
    handlerOptions.value = await apiCronTaskOptions()
}

const editFormRef = ref()
const editDialog = reactive({
    visible: false,
    loading: false,
    id: 0,
    form: { name: '', handler: '', cron: '*/5 * * * *', params: '{}', status: 1 }
})

const openEdit = async (row?: Record<string, any>) => {
    await loadOptions()
    editDialog.id = row?.id || 0
    editDialog.form = {
        name: row?.name || '',
        handler: row?.handler || Object.keys(handlerOptions.value)[0] || '',
        cron: row?.cron || '*/5 * * * *',
        params: row ? JSON.stringify(row.params_arr || {}, null, 2) : '{}',
        status: row?.status ?? 1
    }
    editDialog.visible = true
}

const handleSubmit = async () => {
    await editFormRef.value?.validate?.()
    editDialog.loading = true
    try {
        const params: Record<string, any> = {
            name: editDialog.form.name,
            handler: editDialog.form.handler,
            cron: editDialog.form.cron,
            params: editDialog.form.params,
            status: editDialog.form.status
        }
        if (editDialog.id) {
            params.id = editDialog.id
            await apiCronTaskEdit(params)
        } else {
            await apiCronTaskAdd(params)
        }
        feedback.msgSuccess('保存成功')
        editDialog.visible = false
        getLists()
    } finally {
        editDialog.loading = false
    }
}

const handleToggle = async (row: Record<string, any>, status: number) => {
    await apiCronTaskUpdate({ id: row.id, status })
    feedback.msgSuccess(1 === status ? '已启用' : '已停用')
    getLists()
}

const handleRun = async (row: Record<string, any>) => {
    const data = await apiCronTaskRunNow({ id: row.id })
    if (2 === data.status) {
        feedback.msgError(`执行失败：${data.output || '未知错误'}`)
    } else {
        feedback.msgSuccess(`执行成功：${data.output || '无输出'}`)
    }
    getLists()
}

const handleDelete = async (row: Record<string, any>) => {
    try {
        await feedback.confirm(`确定删除计划任务「${row.name}」？`)
    } catch {
        return
    }
    await apiCronTaskDelete({ id: row.id })
    feedback.msgSuccess('删除成功')
    getLists()
}

const logDrawer = reactive({
    visible: false,
    loading: false,
    name: '',
    taskId: 0,
    lists: [] as Record<string, any>[],
    pager: { page: 1, size: 10, pageCount: 0, count: 0 }
})

const openLogs = async (row: Record<string, any>) => {
    logDrawer.name = row.name
    logDrawer.taskId = row.id
    logDrawer.pager = { page: 1, size: 10, pageCount: 0, count: 0 }
    logDrawer.visible = true
    await getLogs()
}

const getLogs = async () => {
    logDrawer.loading = true
    try {
        const data = await apiCronTaskLogs({
            task_id: logDrawer.taskId,
            page_no: logDrawer.pager.page,
            page_size: logDrawer.pager.size
        })
        logDrawer.lists = data.lists || []
        logDrawer.pager.count = data.count || 0
        logDrawer.pager.pageCount = Math.ceil((data.count || 0) / logDrawer.pager.size)
    } finally {
        logDrawer.loading = false
    }
}

loadOptions()
</script>
