<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="500px"
            @confirm="handleSubmit"
            @close="handleClose"
        >
            <el-form
                class="ls-form"
                ref="formRef"
                :rules="rules"
                :model="formData"
                label-width="80px"
            >
                <el-form-item label="标签名称" prop="name">
                    <el-input
                        class="ls-input"
                        v-model="formData.name"
                        placeholder="请输入标签名称"
                        clearable
                        maxlength="50"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="9999" />
                    <span class="ml-3 text-tx-secondary">值大排前</span>
                </el-form-item>
                <el-form-item label="自动内联">
                    <el-switch v-model="formData.is_inline" :active-value="1" :inactive-value="0" />
                    <span class="ml-3 text-tx-secondary">正文出现标签关键词时自动加内链</span>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <el-radio-group v-model="formData.status">
                        <el-radio v-for="item in statusOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiCmsTagAdd, apiCmsTagEdit } from '@/api/cms/tag'
import Popup from '@/components/popup/index.vue'

interface StatusOption {
    value: number
    label: string
    color: string
}

defineProps<{
    statusOptions: StatusOption[]
}>()

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑标签' : '新增标签'))

const formData = reactive({
    id: '',
    name: '',
    sort: 0,
    status: 1,
    is_inline: 1
})

const rules = {
    name: [{ required: true, message: '请输入标签名称', trigger: ['blur'] }],
    status: [{ required: true, message: '请选择状态', trigger: ['change'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        name: formData.name,
        sort: formData.sort,
        status: formData.status,
        is_inline: formData.is_inline
    }
    mode.value === 'edit'
        ? await apiCmsTagEdit({ ...payload, id: formData.id })
        : await apiCmsTagAdd(payload)
    popupRef.value?.close()
    emit('success')
}

const handleClose = () => {
    emit('close')
}

const open = (type = 'add') => {
    mode.value = type
    popupRef.value?.open()
}

const setFormData = async (data: Record<any, any>) => {
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            //@ts-ignore
            formData[key] = data[key]
        }
    }
}

defineExpose({
    open,
    setFormData
})
</script>
