<template>
    <el-drawer v-model="visible" title="实名认证详情" size="800px" destroy-on-close>
        <!-- 影像放最前：审核员进来看的第一眼是卡面，下面的字段都是卡面的转录结果 -->
        <div class="mb-4" v-if="detailData.id">
            <div class="mb-2 text-tx-regular">证件照片</div>
            <div class="flex gap-4 flex-wrap">
                <div v-for="item in imageItems" :key="item.label" class="text-center">
                    <el-image
                        v-if="item.url"
                        :src="item.url"
                        :preview-src-list="previewList"
                        :initial-index="previewIndex(item.url)"
                        fit="cover"
                        class="w-[150px] h-[96px] rounded border"
                    />
                    <div
                        v-else
                        class="w-[150px] h-[96px] rounded border flex items-center justify-center text-tx-secondary"
                    >
                        暂无
                    </div>
                    <div class="mt-1 text-xs text-tx-secondary">{{ item.label }}</div>
                </div>
            </div>
        </div>
        <el-descriptions v-if="detailData.id" :column="2" border>
            <!-- 栏序照 user_identity 的列序：id → user_id → 姓名 → 证件号 → 性别/生日/民族 → 住址与省市区
                 → 签发机关/有效期限 → 状态/驳回原因 → 时间；用户名是派生栏，贴在用户ID后面 -->
            <el-descriptions-item label="ID" label-width="88px">{{ detailData.id }}</el-descriptions-item>
            <el-descriptions-item label="用户ID">{{ detailData.user_id }}</el-descriptions-item>
            <el-descriptions-item label="用户">{{ detailData.username || '-' }}</el-descriptions-item>
            <el-descriptions-item label="真实姓名">{{ detailData.name || '-' }}</el-descriptions-item>
            <el-descriptions-item label="证件号" :span="2">{{ detailData.id_card || '-' }}</el-descriptions-item>
            <el-descriptions-item label="性别">
                <el-tag :type="tagType(detailData.sex_color)" size="small">{{ detailData.sex_desc || '-' }}</el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="生日">{{ detailData.birthday || '-' }}</el-descriptions-item>
            <el-descriptions-item label="民族">{{ detailData.nation || '-' }}</el-descriptions-item>
            <el-descriptions-item label="证件住址">{{ detailData.address || '-' }}</el-descriptions-item>
            <el-descriptions-item label="证件省份">{{ detailData.province || '-' }}</el-descriptions-item>
            <el-descriptions-item label="证件城市">{{ detailData.city || '-' }}</el-descriptions-item>
            <el-descriptions-item label="证件区县">{{ detailData.district || '-' }}</el-descriptions-item>
            <el-descriptions-item label="签发机关">{{ detailData.issue_authority || '-' }}</el-descriptions-item>
            <el-descriptions-item label="有效期限">{{ detailData.valid_period || '-' }}</el-descriptions-item>
            <el-descriptions-item label="状态">
                <el-tag :type="tagType(detailData.status_color)" size="small">
                    {{ detailData.status_desc || '-' }}
                </el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="驳回原因">{{ detailData.reject_reason || '-' }}</el-descriptions-item>
            <el-descriptions-item label="创建时间">{{ detailData.create_time || '-' }}</el-descriptions-item>
            <el-descriptions-item label="更新时间">{{ detailData.update_time || '-' }}</el-descriptions-item>
        </el-descriptions>
    </el-drawer>
</template>
<script lang="ts" setup name="userIdentityDetail">
import { apiUserIdentityDetail } from '@/api/user/identity'

const visible = ref(false)
// 后端配色档位(success/info/primary/warning/error) → el-tag 类型
const tagType = (color: string) => (color === 'error' ? 'danger' : color || 'info')
const detailData = reactive<Record<string, any>>({
    id: '',
    user_id: '',
    username: '',
    name: '',
    id_card: '',
    sex_desc: '',
    sex_color: '',
    birthday: '',
    nation: '',
    address: '',
    province: '',
    city: '',
    district: '',
    issue_authority: '',
    valid_period: '',
    front_image: '',
    back_image: '',
    face_image: '',
    front_image_desc: '',
    back_image_desc: '',
    face_image_desc: '',
    status: 0,
    status_desc: '',
    status_color: '',
    reject_reason: '',
    create_time: '',
    update_time: ''
})

const imageItems = computed(() => [
    { label: '人脸照片', url: detailData.face_image_desc || detailData.face_image },
    { label: '身份证正面', url: detailData.front_image_desc || detailData.front_image },
    { label: '身份证反面', url: detailData.back_image_desc || detailData.back_image }
])
const previewList = computed(() => imageItems.value.map((item) => item.url).filter(Boolean))
const previewIndex = (url: string) => previewList.value.indexOf(url)

const open = async (id: number | string) => {
    const data = await apiUserIdentityDetail({ id })
    Object.keys(detailData).forEach((key) => {
        detailData[key] = data[key] ?? ''
    })
    visible.value = true
}

const close = () => {
    visible.value = false
}

defineExpose({ open, close })
</script>
