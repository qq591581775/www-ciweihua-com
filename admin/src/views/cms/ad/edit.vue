<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="600px"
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
                <el-form-item label="广告位" prop="position_id">
                    <el-select v-model="formData.position_id" placeholder="请选择广告位" clearable>
                        <el-option
                            v-for="item in positionOptions"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="广告标题" prop="title">
                    <el-input
                        v-model="formData.title"
                        placeholder="请输入广告标题"
                        clearable
                        maxlength="100"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="广告图片" prop="image">
                    <material-picker v-model="formData.image" :limit="1" exclude-domain />
                </el-form-item>
                <el-form-item label="跳转链接" prop="link_url">
                    <el-input
                        v-model="formData.link_url"
                        placeholder="https:// 开头的完整链接"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="投放时间">
                    <el-date-picker
                        v-model="formData.time_range"
                        type="datetimerange"
                        range-separator="至"
                        start-placeholder="开始时间"
                        end-placeholder="结束时间"
                        value-format="YYYY-MM-DD HH:mm:ss"
                    />
                    <span class="ml-3 text-tx-secondary">不选表示永久投放</span>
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

import { apiCmsAdAdd, apiCmsAdEdit } from '@/api/cms/ad'
import MaterialPicker from '@/components/material/picker.vue'
import Popup from '@/components/popup/index.vue'

interface StatusOption {
    value: number
    label: string
    color: string
}

defineProps<{
    statusOptions: StatusOption[]
    positionOptions: any[]
}>()

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑广告' : '新增广告'))

const formData = reactive({
    id: '',
    position_id: '',
    title: '',
    image: '',
    link_url: '',
    start_time: '',
    end_time: '',
    time_range: [] as string[],
    sort: 0,
    status: 1
})

const rules = {
    position_id: [{ required: true, message: '请选择广告位', trigger: ['change'] }],
    title: [{ required: true, message: '请输入广告标题', trigger: ['blur'] }],
    image: [{ required: true, message: '请上传广告图片', trigger: ['change'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        position_id: formData.position_id,
        title: formData.title,
        image: formData.image,
        link_url: formData.link_url,
        start_time: formData.time_range?.[0] || '',
        end_time: formData.time_range?.[1] || '',
        sort: formData.sort,
        status: formData.status
    }
    mode.value === 'edit'
        ? await apiCmsAdEdit({ ...payload, id: formData.id })
        : await apiCmsAdAdd(payload)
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
    if (data.start_time || data.end_time) {
        formData.time_range = [data.start_time || '', data.end_time || '']
    }
}

defineExpose({
    open,
    setFormData
})
</script>
