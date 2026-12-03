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
            <el-form
                class="ls-form"
                ref="formRef"
                :rules="rules"
                :model="formData"
                label-width="90px"
            >
                <el-form-item label="站点名称" prop="name">
                    <el-input
                        v-model="formData.name"
                        placeholder="请输入站点名称"
                        clearable
                        maxlength="100"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="站点链接" prop="url">
                    <el-input
                        v-model="formData.url"
                        placeholder="https:// 开头的完整链接"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="站点Logo" prop="logo">
                    <material-picker v-model="formData.logo" :limit="1" exclude-domain />
                </el-form-item>
                <el-form-item label="分组" prop="group_name">
                    <el-input
                        v-model="formData.group_name"
                        placeholder="如：友情链接、合作伙伴"
                        clearable
                        maxlength="50"
                    />
                </el-form-item>
                <el-form-item label="描述" prop="description">
                    <el-input
                        v-model="formData.description"
                        type="textarea"
                        :autosize="{ minRows: 3, maxRows: 5 }"
                        placeholder="请输入站点描述"
                        maxlength="255"
                        show-word-limit
                    />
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

import { apiCmsLinkAdd, apiCmsLinkEdit } from '@/api/cms/link'
import MaterialPicker from '@/components/material/picker.vue'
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
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑链接' : '新增链接'))

const formData = reactive({
    id: '',
    name: '',
    url: '',
    logo: '',
    group_name: '',
    description: '',
    sort: 0,
    status: 1
})

const rules = {
    name: [{ required: true, message: '请输入站点名称', trigger: ['blur'] }],
    url: [{ required: true, message: '请输入站点链接', trigger: ['blur'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        name: formData.name,
        url: formData.url,
        logo: formData.logo,
        group_name: formData.group_name,
        description: formData.description,
        sort: formData.sort,
        status: formData.status
    }
    mode.value === 'edit'
        ? await apiCmsLinkEdit({ ...payload, id: formData.id })
        : await apiCmsLinkAdd(payload)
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
