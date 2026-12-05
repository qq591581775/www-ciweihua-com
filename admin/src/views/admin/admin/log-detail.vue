<template>
    <el-drawer v-model="visible" title="操作日志详情" size="800px" destroy-on-close>
        <el-descriptions v-if="detailData.id" :column="1" border>
            <!-- 栏序照列表列序：id → 管理员 → 操作 → 链接 → IP → 时间 → 参数 → 结果 -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="管理员ID">{{ detailData.admin_id || '-' }}</el-descriptions-item>
            <el-descriptions-item label="管理员">{{ detailData.admin_name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="客户端">
                <el-tag :type="tagType(detailData.terminal_color)" size="small">
                    {{ detailData.terminal_desc || detailData.terminal || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="操作">{{ detailData.action || '-' }}</el-descriptions-item>
            <el-descriptions-item label="访问链接">{{ detailData.url || '-' }}</el-descriptions-item>
            <el-descriptions-item label="IP">{{ detailData.ip || '-' }}</el-descriptions-item>
            <el-descriptions-item label="操作时间">{{ detailData.create_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="请求参数">
                <pre class="admin-log-pre">{{ pretty(detailData.params) }}</pre>
            </el-descriptions-item>
            <el-descriptions-item label="返回结果">
                <pre class="admin-log-pre">{{ pretty(detailData.result) }}</pre>
            </el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="adminLogDetail">
import { apiLogDetail } from '@/api/admin/log'
import { tagType } from '@/utils/util'

const visible = ref(false)
const detailData = reactive<Record<string, any>>({
    id: '',
    admin_id: '',
    admin_name: '',
    terminal: '',
    terminal_desc: '',
    terminal_color: '',
    action: '',
    url: '',
    ip: '',
    create_time: '',
    params: '',
    result: ''
})

// params / result 存的是 JSON 串，能解析就缩进美化，解析不了原样展示
const pretty = (raw: string) => {
    if (!raw) return '-'
    try {
        return JSON.stringify(JSON.parse(raw), null, 2)
    } catch {
        return raw
    }
}

const open = async (id: number | string) => {
    const data = await apiLogDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    visible.value = true
}

defineExpose({ open })
</script>
<style scoped>
.admin-log-pre {
    margin: 0;
    max-height: 320px;
    overflow: auto;
    white-space: pre-wrap;
    word-break: break-all;
    font-size: 12px;
    line-height: 1.6;
}
</style>
