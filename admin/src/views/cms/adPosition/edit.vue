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
                label-width="90px"
            >
                <el-form-item label="广告位名称" prop="name">
                    <el-input
                        class="ls-input"
                        v-model="formData.name"
                        placeholder="请输入广告位名称"
                        clearable
                        maxlength="50"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="标识" prop="code">
                    <el-input
                        v-model="formData.code"
                        placeholder="如：home_banner"
                        clearable
                        maxlength="50"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="建议宽度" prop="width">
                    <el-input-number v-model="formData.width" :min="0" :max="9999" />
                    <span class="ml-3 text-tx-secondary">px</span>
                </el-form-item>
                <el-form-item label="建议高度" prop="height">
                    <el-input-number v-model="formData.height" :min="0" :max="9999" />
                    <span class="ml-3 text-tx-secondary">px</span>
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="9999" />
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

import { apiCmsAdPositionAdd, apiCmsAdPositionEdit } from '@/api/cms/adPosition'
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
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑广告位' : '新增广告位'))

const formData = reactive({
    id: '',
    name: '',
    code: '',
    width: 0,
    height: 0,
    sort: 0,
    status: 1
})

const rules = {
    name: [{ required: true, message: '请输入广告位名称', trigger: ['blur'] }],
    code: [{ required: true, message: '请输入广告位标识', trigger: ['blur'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        name: formData.name,
        code: formData.code,
        width: formData.width,
        height: formData.height,
        sort: formData.sort,
        status: formData.status
    }
    mode.value === 'edit'
        ? await apiCmsAdPositionEdit({ ...payload, id: formData.id })
        : await apiCmsAdPositionAdd(payload)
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
