<template>
    <div class="user-config">
        <el-card class="!border-none" shadow="never">
            <template #header>
                <div class="flex items-center justify-between">
                    <span class="font-medium">用户配置</span>
                    <el-button v-perms="['user.config/setUser']" type="primary" :loading="saving" @click="handleSave">
                        保存配置
                    </el-button>
                </div>
            </template>
            <el-form
                class="ls-form"
                :model="formData"
                label-width="140px"
                v-loading="loading"
            >
                <el-form-item label="用户默认头像">
                    <div>
                        <material-picker v-model="formData.user_avatar" :limit="1" />
                        <div class="form-tips">新注册用户没有上传头像时使用</div>
                    </div>
                </el-form-item>
                <el-form-item label="注册赠送积分">
                    <div>
                        <el-input-number v-model="formData.gift_score" :min="0" :max="999999" />
                        <div class="form-tips">新用户注册成功后一次性发放</div>
                    </div>
                </el-form-item>
                <el-form-item label="强制绑定手机">
                    <el-switch v-model="formData.coerce_mobile" :active-value="1" :inactive-value="0" />
                    <div class="form-tips ml-3">开启后用户需绑定手机号才能使用完整功能</div>
                </el-form-item>
                <el-form-item label="登录政策协议">
                    <el-switch v-model="formData.login_agreement" :active-value="1" :inactive-value="0" />
                    <div class="form-tips ml-3">开启后登录页展示服务协议与隐私政策</div>
                </el-form-item>
            </el-form>
        </el-card>
    </div>
</template>
<script lang="ts" setup name="userConfig">
import { apiUserConfigGet, apiUserConfigSet } from '@/api/user/config'
import feedback from '@/utils/feedback'

const loading = ref(true)
const saving = ref(false)
const formData = reactive({
    user_avatar: '',
    gift_score: 0,
    coerce_mobile: 0,
    login_agreement: 1
})

const getData = async () => {
    loading.value = true
    try {
        const data = await apiUserConfigGet()
        Object.keys(formData).forEach((key) => {
            const value = data[key]
            if (value !== undefined && value !== null) {
                ;(formData as Record<string, any>)[key] = value
            }
        })
    } finally {
        loading.value = false
    }
}

const handleSave = async () => {
    saving.value = true
    try {
        await apiUserConfigSet({ ...formData })
        feedback.success('保存成功')
    } finally {
        saving.value = false
    }
}

onMounted(getData)
</script>
