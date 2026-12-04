<template>
    <el-drawer v-model="visible" title="登录设备详情" size="800px" destroy-on-close>
        <el-descriptions :column="1" border v-if="detailData.id">
            <!-- 栏序照 admin_token 的列序：id → admin_id → terminal → token → update_time → expire_time；
                 派生栏贴着自己的来源列（管理员姓名跟在管理员ID后，状态紧跟过期时间，状态就是它算出来的） -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="管理员ID">{{ detailData.admin_id }}</el-descriptions-item>
            <el-descriptions-item label="管理员">{{ detailData.admin?.nickname || '-' }}</el-descriptions-item>
            <el-descriptions-item label="终端">
                <el-tag :type="tagType(detailData.terminal_color)" size="small">
                    {{ detailData.terminal_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="令牌">{{ detailData.token || '-' }}</el-descriptions-item>
            <el-descriptions-item label="最近活跃">{{ detailData.update_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="过期时间">{{ detailData.expire_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="状态">
                <el-tag :type="tagType(detailData.status_color)" size="small">{{ detailData.status_desc }}</el-tag>
            </el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="adminTokenDetail">
import { tagType } from '@/utils/util'
import { apiTokenDetail } from '@/api/admin/token'

const visible = ref(false)
const detailData = reactive<Record<string, any>>({
    id: '',
    admin_id: '',
    admin: {},
    terminal_desc: '',
    terminal_color: '',
    is_valid: 0,
    status_desc: '',
    status_color: '',
    token: '',
    update_time: '',
    expire_time: ''
})

const open = async (id: number | string) => {
    const data = await apiTokenDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    // 关联缺行时补回空对象，保证 ?. 读法不炸
    detailData.admin = data.admin ?? {}
    visible.value = true
}

defineExpose({ open })
</script>
