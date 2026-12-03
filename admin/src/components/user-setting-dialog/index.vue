<!-- 个人设置弹窗 -->
<template>
    <el-dialog v-model="dialogVisible" title="个人设置" width="500px" destroy-on-close>
        <el-form
            ref="formRef"
            class="ls-form"
            :model="formData"
            :rules="rules"
            label-width="100px"
        >
            <el-form-item label="头像：" prop="avatar">
                <material-picker v-model="formData.avatar" :limit="1" />
            </el-form-item>

            <el-form-item label="用户名：" prop="username">
                <div class="w-80">
                    <el-input v-model="formData.username" disabled />
                </div>
            </el-form-item>
            <el-form-item label="手机号：" prop="mobile">
                <div class="w-80">
                    <el-input v-model="formData.mobile" placeholder="请输入手机号" />
                </div>
            </el-form-item>
            <el-form-item label="邮箱：" prop="email">
                <div class="w-80">
                    <el-input v-model="formData.email" placeholder="请输入邮箱" />
                </div>
            </el-form-item>

            <el-form-item label="昵称：" prop="nickname">
                <div class="w-80">
                    <el-input v-model="formData.nickname" placeholder="请输入昵称" />
                </div>
            </el-form-item>

            <el-form-item label="当前密码：" prop="password_old">
                <div class="w-80">
                    <el-input
                        v-model.trim="formData.password_old"
                        placeholder="修改密码时必填, 不修改密码时留空"
                        type="password"
                        show-password
                    />
                </div>
            </el-form-item>

            <el-form-item label="新的密码：" prop="password">
                <div class="w-80">
                    <el-input
                        v-model.trim="formData.password"
                        placeholder="修改密码时必填, 不修改密码时留空"
                        type="password"
                        show-password
                    />
                </div>
            </el-form-item>

            <el-form-item label="确定密码：" prop="password_confirm">
                <div class="w-80">
                    <el-input
                        v-model.trim="formData.password_confirm"
                        placeholder="修改密码时必填, 不修改密码时留空"
                        type="password"
                        show-password
                    />
                </div>
            </el-form-item>
        </el-form>

        <template #footer>
            <el-button type="primary" @click="handleSubmit">保存</el-button>
            <el-button @click="dialogVisible = false">取消</el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts" name="UserSettingDialog">
import type { FormInstance } from 'element-plus'

import { apiAdminEditSelf } from '@/api/admin/admin'
import useUserStore from '@/stores/modules/user'
import feedback from '@/utils/feedback'

const formRef = ref<FormInstance>()
const userStore = useUserStore()
// 弹窗可见
const dialogVisible = ref(false)
// 表单数据
const formData = reactive({
    avatar: '', // 头像
    username: '', // 用户名
    mobile: '',
    email: '',
    nickname: '', // 昵称
    password_old: '', // 当前密码
    password: '', // 新的密码
    password_confirm: '' // 确定密码
})

// 表单校验规则
const rules = reactive<object>({
    avatar: [
        {
            required: true,
            message: '头像不能为空',
            trigger: ['change']
        }
    ],
    nickname: [
        {
            required: true,
            message: '请输入昵称',
            trigger: ['blur']
        }
    ]
})

// 打开弹窗
const open = () => {
    resetForm()
    getUser()
    dialogVisible.value = true
}

// 重置表单
const resetForm = () => {
    formData.avatar = ''
    formData.username = ''
    formData.mobile = ''
    formData.email = ''
    formData.nickname = ''
    formData.password_old = ''
    formData.password = ''
    formData.password_confirm = ''
    formRef.value?.clearValidate()
}

// 获取个人设置
const getUser = () => {
    const userInfo = userStore.userInfo as Record<string, string>
    for (const key in formData) {
        const k = key as keyof typeof formData
        formData[k] = (userInfo[key] as string) || ''
    }
    formData.avatar = userInfo.avatar_desc || userInfo.avatar
}

// 设置个人设置
const setUser = async () => {
    if (formData.password_old || formData.password || formData.password_confirm) {
        if (!formData.password_old) {
            return feedback.msgError('请输入当前密码')
        }

        if (!formData.password) {
            return feedback.msgError('请输入新的密码')
        }

        if (!formData.password_confirm) {
            return feedback.msgError('请输入确定密码')
        }

        if (formData.password_confirm != formData.password) {
            return feedback.msgError('两次输入的密码不一样')
        }
    }

    if (formData.password_old && formData.password && formData.password_confirm) {
        if (formData.password_old.length < 6 || formData.password_old.length > 32) {
            return feedback.msgError('密码长度在6到32之间')
        }
        if (formData.password.length < 6 || formData.password.length > 32) {
            return feedback.msgError('密码长度在6到32之间')
        }
        if (formData.password_confirm.length < 6 || formData.password_confirm.length > 32) {
            return feedback.msgError('密码长度在6到32之间')
        }
    }
    await apiAdminEditSelf(formData)
    userStore.getUserInfo()
    dialogVisible.value = false
    feedback.msgSuccess('保存成功')
}

// 提交数据
const handleSubmit = async () => {
    await formRef.value?.validate()
    setUser()
}

defineExpose({ open })
</script>

<style lang="scss" scoped></style>
