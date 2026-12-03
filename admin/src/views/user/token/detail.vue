<template>
    <el-drawer v-model="visible" title="登录设备详情" size="800px" destroy-on-close>
        <el-descriptions :column="1" border v-if="detailData.id">
            <!-- 栏序照 user_token 的列序：id → user_id → terminal → browser → token → update_time → expire_time；
                 派生栏贴着自己的来源列（状态紧跟过期时间，状态就是它算出来的） -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="用户ID">{{ detailData.user_id }}</el-descriptions-item>
            <el-descriptions-item label="终端">
                <el-tag :type="tagType(detailData.terminal_color)" size="small">
                    {{ detailData.terminal_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="浏览器">{{ detailData.browser || '-' }}</el-descriptions-item>
            <el-descriptions-item label="令牌">{{ detailData.token || '-' }}</el-descriptions-item>
            <el-descriptions-item label="最近活跃">{{ detailData.update_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="过期时间">{{ detailData.expire_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="状态">
                <el-tag :type="tagType(detailData.status_color)" size="small">{{ detailData.status_desc }}</el-tag>
            </el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="userTokenDetail">
import { apiUserTokenDetail } from '@/api/user/token'

const visible = ref(false)
// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')
const detailData = reactive<Record<string, any>>({
    id: '',
    user_id: '',
    terminal_desc: '',
    terminal_color: '',
    browser: '',
    is_valid: 0,
    status_desc: '',
    status_color: '',
    token: '',
    update_time: '',
    expire_time: ''
})

const open = async (id: number | string) => {
    const data = await apiUserTokenDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    visible.value = true
}

defineExpose({ open })
</script>
