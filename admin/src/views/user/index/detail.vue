<template>
    <el-drawer v-model="visible" title="用户详情" size="800px" destroy-on-close>
        <!-- 形状照登录设备详情抽屉（user/token/detail.vue）：单栏 descriptions、纯只读、
             栏序与内容等于 user 表物理列 + 关联表带出的分组；
             实名认证/收货地址这类各自独立表的资料不在此列，要看走各自的页面 -->
        <el-descriptions :column="1" border v-if="detailData.id">
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="用户SN">{{ detailData.sn || '-' }}</el-descriptions-item>
            <el-descriptions-item label="用户名">{{ detailData.username || '-' }}</el-descriptions-item>
            <el-descriptions-item label="昵称">{{ detailData.nickname || '-' }}</el-descriptions-item>
            <el-descriptions-item label="头像">
                <el-avatar :src="detailData.avatar" :size="40" />
            </el-descriptions-item>
            <el-descriptions-item label="手机号码">{{ detailData.mobile || '-' }}</el-descriptions-item>
            <el-descriptions-item label="邮箱">{{ detailData.email || '-' }}</el-descriptions-item>
            <el-descriptions-item label="注册来源">{{ detailData.terminal_desc || '-' }}</el-descriptions-item>
            <!-- 分组来自关联表；没有关联行就是未分组 -->
            <el-descriptions-item label="用户分组">{{ detailData.group_name || '未分组' }}</el-descriptions-item>
            <el-descriptions-item label="状态">
                <el-tag :type="detailData.status === 1 ? 'success' : 'danger'" size="small">
                    {{ detailData.status_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="注册时间">{{ detailData.create_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="更新时间">{{ detailData.update_time || '-' }}</el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="userDetail">
import { apiUserIndexDetail } from '@/api/user/index'

const visible = ref(false)
// 纯只读：单字段编辑入口（popover-input + user.index/edit）已按用户口径整体摘除，
// 后台唯一的写入口是列表的行内「状态」开关，账号内容一律由用户端自己改。
// 键名 = user 表列名；terminal_desc/status_desc 是后端枚举映射的展示值，
// password 是哈希，不出详情栏
const detailData = reactive<Record<string, any>>({
    id: '',
    sn: '',
    username: '',
    nickname: '',
    avatar: '',
    mobile: '',
    email: '',
    terminal_desc: '',
    group_name: '',
    status: 1,
    status_desc: '',
    create_time: '',
    update_time: ''
})

const open = async (id: number | string) => {
    const data = await apiUserIndexDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    detailData.avatar = data.avatar_desc || data.avatar || ''
    visible.value = true
}

defineExpose({ open })
</script>
