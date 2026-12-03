<template>
    <el-drawer v-model="visible" title="用户日志详情" size="800px" destroy-on-close>
        <el-descriptions v-if="detailData.id" :column="1" border>
            <!-- 栏序照 user_log 的列序：id → user_id → nickname → sn → type → terminal → browser → ip → create_time -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="用户ID">{{ detailData.user_id ?? '-' }}</el-descriptions-item>
            <el-descriptions-item label="昵称">{{ detailData.nickname || '-' }}</el-descriptions-item>
            <el-descriptions-item label="SN">{{ detailData.sn || '-' }}</el-descriptions-item>
            <el-descriptions-item label="事件类型">
                <el-tag :type="tagType(detailData.type_color)" size="small">
                    {{ detailData.type_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="终端">
                <el-tag :type="tagType(detailData.terminal_color)" size="small">
                    {{ detailData.terminal_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="浏览器">{{ detailData.browser || '-' }}</el-descriptions-item>
            <el-descriptions-item label="IP">{{ detailData.ip || '-' }}</el-descriptions-item>
            <el-descriptions-item label="操作时间">{{ detailData.create_time || '-' }}</el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="userLogDetail">
import { apiUserLogDetail } from '@/api/user/log'

const visible = ref(false)
const detailData = reactive<Record<string, any>>({
    id: '',
    user_id: '',
    nickname: '',
    sn: '',
    type: '',
    type_desc: '',
    type_color: '',
    terminal: '',
    terminal_desc: '',
    terminal_color: '',
    browser: '',
    ip: '',
    create_time: ''
})

// 后端配色档位(success/info/primary/warning/error) → el-tag 类型；error 在 Element 里叫 danger
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info') as
    | 'success'
    | 'primary'
    | 'warning'
    | 'info'
    | 'danger'

const open = async (id: number | string) => {
    const data = await apiUserLogDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    visible.value = true
}

defineExpose({ open })
</script>
