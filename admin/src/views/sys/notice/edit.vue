<template>
    <el-dialog
        :title="mode === 'add' ? '新增通知场景' : '编辑通知场景'"
        v-model="visible"
        width="640px"
        @close="close"
    >
        <el-form ref="formRef" :model="formData" :rules="rules" label-width="110px">
            <el-form-item label="场景名称" prop="name">
                <el-input v-model="formData.name" placeholder="如 新订单通知" />
            </el-form-item>
            <el-form-item label="场景标识" prop="scene">
                <el-input v-model="formData.scene" placeholder="如 order_paid，代码里按此标识触发" />
            </el-form-item>
            <el-form-item label="发送方式" prop="channels">
                <el-checkbox-group v-model="formData.channels">
                    <el-checkbox
                        v-for="item in channelOptions"
                        :key="item.value"
                        :value="item.value"
                    >
                        {{ item.label }}
                    </el-checkbox>
                </el-checkbox-group>
            </el-form-item>
            <el-form-item label="接收人">
                <el-input
                    v-model="formData.receivers"
                    type="textarea"
                    :rows="2"
                    placeholder="邮箱或手机号，多个用逗号分隔"
                />
                <div class="text-tx-secondary text-xs mt-1">
                    站内通知不区分接收人，会直接写入通知记录；邮件/短信/钉钉按这里的地址投递。
                </div>
            </el-form-item>
            <el-form-item label="内容模板">
                <el-input
                    v-model="formData.template"
                    type="textarea"
                    :rows="5"
                    placeholder="支持 {变量名} 占位，例如：您在 {时间} 有一条新通知"
                />
            </el-form-item>
            <el-form-item label="备注">
                <el-input v-model="formData.remark" placeholder="选填" />
            </el-form-item>
            <el-form-item label="状态">
                <el-switch v-model="formData.status" :active-value="1" :inactive-value="0" />
            </el-form-item>
        </el-form>
        <template #footer>
            <el-button @click="close">取消</el-button>
            <el-button type="primary" :loading="saving" @click="handleSubmit">确定</el-button>
        </template>
    </el-dialog>
</template>
<script lang="ts" setup>
import { apiSysNoticeAdd, apiSysNoticeEdit } from '@/api/sys/notice'
import type { FormInstance } from 'element-plus'
import feedback from '@/utils/feedback'

const emit = defineEmits<{ (e: 'success'): void; (e: 'close'): void }>()

const visible = ref(false)
const saving = ref(false)
const mode = ref<'add' | 'edit'>('add')
const formRef = shallowRef<FormInstance>()

const channelOptions = [
    { value: 'site', label: '站内' },
    { value: 'mail', label: '邮件' },
    { value: 'sms', label: '短信' },
    { value: 'dingtalk', label: '钉钉' }
]

const initialData = () => ({
    id: 0,
    name: '',
    scene: '',
    channels: ['site'] as string[],
    receivers: '',
    template: '',
    remark: '',
    status: 1
})
const formData = reactive(initialData())

const rules = {
    name: [{ required: true, message: '请输入场景名称', trigger: 'blur' }],
    scene: [{ required: true, message: '请输入场景标识', trigger: 'blur' }],
    channels: [{ required: true, message: '至少选择一种发送方式', trigger: 'change' }]
}

const open = (type: 'add' | 'edit') => {
    mode.value = type
    visible.value = true
}

const setFormData = (data: any) => {
    Object.assign(formData, {
        id: data.id,
        name: data.name,
        scene: data.scene,
        channels: String(data.channels || '')
            .split(',')
            .filter(Boolean),
        receivers: data.receivers,
        template: data.template,
        remark: data.remark,
        status: data.status
    })
}

const close = () => {
    visible.value = false
    Object.assign(formData, initialData())
    emit('close')
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    saving.value = true
    try {
        if (mode.value === 'add') {
            await apiSysNoticeAdd({ ...formData })
            feedback.msgSuccess('添加成功')
        } else {
            await apiSysNoticeEdit({ ...formData })
            feedback.msgSuccess('编辑成功')
        }
        emit('success')
        visible.value = false
    } finally {
        saving.value = false
    }
}

defineExpose({ open, setFormData })
</script>
