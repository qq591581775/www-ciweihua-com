<template>
    <el-drawer v-model="visible" title="收货地址详情" size="800px" destroy-on-close>
        <el-descriptions :column="1" border v-if="detailData.id">
            <!-- 栏序照 user_address 的列序：id → user_id → consignee → mobile → province → city → district → detail → is_default → 时间；
                 用户名与「完整地址」是派生栏，各自贴着自己的来源列（用户名跟着用户ID，完整地址跟着详细地址） -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="用户ID">{{ detailData.user_id }}</el-descriptions-item>
            <el-descriptions-item label="用户">{{ detailData.username || '-' }}</el-descriptions-item>
            <el-descriptions-item label="收货人">{{ detailData.consignee || '-' }}</el-descriptions-item>
            <el-descriptions-item label="联系电话">{{ detailData.mobile || '-' }}</el-descriptions-item>
            <el-descriptions-item label="省份">{{ detailData.province || '-' }}</el-descriptions-item>
            <el-descriptions-item label="城市">{{ detailData.city || '-' }}</el-descriptions-item>
            <el-descriptions-item label="区县">{{ detailData.district || '-' }}</el-descriptions-item>
            <el-descriptions-item label="详细地址">{{ detailData.detail || '-' }}</el-descriptions-item>
            <el-descriptions-item label="完整地址">{{ detailData.address_desc || '-' }}</el-descriptions-item>
            <el-descriptions-item label="地址类型">
                <el-tag :type="tagType(detailData.is_default_color)" size="small">
                    {{ detailData.is_default_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="创建时间">{{ detailData.create_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="更新时间">{{ detailData.update_time || '-' }}</el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="userAddressDetail">
import { apiUserAddressDetail } from '@/api/user/address'

const visible = ref(false)
// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')
const detailData = reactive<Record<string, any>>({
    id: '',
    user_id: '',
    username: '',
    consignee: '',
    mobile: '',
    province: '',
    city: '',
    district: '',
    detail: '',
    address_desc: '',
    is_default_desc: '',
    is_default_color: '',
    create_time: '',
    update_time: ''
})

const open = async (id: number | string) => {
    const data = await apiUserAddressDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    visible.value = true
}

defineExpose({ open })
</script>
