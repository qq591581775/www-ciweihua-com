<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="550px"
            @confirm="handleSubmit"
            @close="handleClose"
        >
            <el-form ref="formRef" :model="formData" label-width="84px" :rules="formRules">
                <!-- ID：仅编辑时显示，不可编辑 -->
                <el-form-item v-if="mode == 'edit'" label="ID">
                    <el-input :model-value="formData.id" disabled />
                </el-form-item>
                <!-- 用户名 -->
                <el-form-item label="用户名" prop="username">
                    <el-input
                        v-model="formData.username"
                        placeholder="字母开头，可含数字、下划线"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="手机号" prop="mobile">
                    <el-input v-model="formData.mobile" placeholder="请输入手机号" clearable />
                </el-form-item>
                <el-form-item label="邮箱" prop="email">
                    <el-input v-model="formData.email" placeholder="请输入邮箱" clearable />
                </el-form-item>
                <!-- 管理员头像：素材库选取，或裁剪本地图片后上传 -->
                <el-form-item label="头像">
                    <div>
                        <div class="flex items-center gap-2">
                            <material-picker v-model="formData.avatar" :limit="1" round />
                            <el-button size="small" @click="showCropper = true">裁剪上传</el-button>
                        </div>
                        <div class="form-tips">建议尺寸：100*100px，支持jpg，jpeg，png格式</div>
                    </div>
                </el-form-item>

                <!-- 昵称 -->
                <el-form-item label="昵称" prop="nickname">
                    <el-input v-model="formData.nickname" placeholder="请输入昵称" clearable />
                </el-form-item>

                <!-- 角色选择框 -->
                <el-form-item label="角色" prop="role_id" v-if="formData.root != 1">
                    <el-select
                        v-model="formData.role_id"
                        class="flex-1"
                        multiple
                        placeholder="请选择角色"
                        clearable
                    >
                        <el-option
                            v-for="(item, index) in optionsData.role"
                            :key="index"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>

                <!-- 密码输入框：新增必填，编辑不填则不修改 -->
                <el-form-item label="密码" prop="password">
                    <el-input
                        v-model="formData.password"
                        show-password
                        clearable
                        :placeholder="mode == 'edit' ? '不修改请留空' : '请输入密码'"
                    />
                </el-form-item>

                <el-form-item label="状态" v-if="formData.root != 1">
                    <el-switch v-model="formData.status" :active-value="1" :inactive-value="0" />
                </el-form-item>

                <!-- 创建/更新时间：仅编辑时显示，不可编辑 -->
                <template v-if="mode == 'edit'">
                    <el-form-item label="创建时间">
                        <el-input :model-value="formData.create_time" disabled />
                    </el-form-item>
                    <el-form-item label="更新时间">
                        <el-input :model-value="formData.update_time" disabled />
                    </el-form-item>
                </template>
            </el-form>
        </popup>
        <image-cropper
            v-model="showCropper"
            :ratio="[1, 1]"
            tip="头像建议 1:1，拖动选区后点击「确定并上传」"
            @success="onCropSuccess"
        />
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiAdminAdd, apiAdminDetail, apiAdminEdit } from '@/api/admin/admin'
import { apiRoleAll } from '@/api/admin/role'
import Popup from '@/components/popup/index.vue'
import { useDictOptions } from '@/hooks/useDictOptions'
import feedback from '@/utils/feedback'
import { extractUploadUrl } from '@/utils/upload'

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => {
    return mode.value == 'edit' ? '编辑管理员' : '新增管理员'
})
const formData = reactive({
    id: '',
    username: '',
    mobile: '',
    email: '',
    nickname: '',
    role_id: [],
    avatar: '',
    password: '',
    status: 1,
    root: 0,
    create_time: '',
    update_time: ''
})

// 裁剪上传：上传成功后把图片地址写回头像字段（兼容后端几种返回结构）
const showCropper = ref(false)
const onCropSuccess = (res: any) => {
    const url = extractUploadUrl(res)
    if (!url) {
        feedback.msgError('上传成功但未返回图片地址')
        return
    }
    formData.avatar = url
    feedback.msgSuccess('头像已上传')
}
const roleIdValidator = (rule: object, value: string, callback: any) => {
    if (formData.root) {
        callback()
    } else {
        if (formData.role_id.length) {
            callback()
        } else {
            callback(new Error('请选择角色'))
        }
    }
}
const formRules = reactive({
    username: [
        {
            required: true,
            message: '请输入用户名',
            trigger: ['blur']
        },
        {
            pattern: /^[A-Za-z][A-Za-z0-9_]{2,31}$/,
            message: '用户名须以字母开头，仅含字母、数字、下划线',
            trigger: ['blur']
        }
    ],
    nickname: [
        {
            max: 16,
            message: '昵称最长16个字符',
            trigger: ['blur']
        }
    ],
    role_id: [
        {
            required: true,
            validator: roleIdValidator
        }
    ],
    password: [
        {
            required: true,
            message: '请输入密码',
            trigger: ['blur']
        }
    ] as any[]
})
const { optionsData } = useDictOptions<{
    role: any[]
}>({
    role: {
        api: apiRoleAll
    }
})

const handleSubmit = async () => {
    await formRef.value?.validate()
    mode.value == 'edit' ? await apiAdminEdit(formData) : await apiAdminAdd(formData)
    popupRef.value?.close()
    emit('success')
}

const open = (type = 'add') => {
    mode.value = type
    popupRef.value?.open()
}

const setFormData = async (row: any) => {
    formRules.password = []
    const data = await apiAdminDetail({
        id: row.id
    })
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            ;(formData as Record<string, unknown>)[key] = data[key]
        }
    }
    formData.avatar = data.avatar_desc || data.avatar
}

const handleClose = () => {
    emit('close')
}

defineExpose({
    open,
    setFormData
})
</script>
