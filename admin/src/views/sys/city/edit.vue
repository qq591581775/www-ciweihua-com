<template>
    <el-dialog
        :title="mode === 'add' ? '新增行政区' : '编辑行政区'"
        v-model="visible"
        width="560px"
        @close="close"
    >
        <el-form ref="formRef" :model="formData" :rules="rules" label-width="110px">
            <el-form-item label="上级行政区">
                <el-tree-select
                    v-model="formData.pid"
                    :data="treeOptions"
                    node-key="id"
                            :props="{ label: 'name', children: 'children' }"
                    check-strictly
                    clearable
                    placeholder="不选则为顶级（省）"
                />
            </el-form-item>
            <el-form-item label="名称" prop="name">
                <el-input v-model="formData.name" placeholder="请输入名称" />
            </el-form-item>
            <el-form-item label="行政区划代码">
                <el-input v-model="formData.code" placeholder="如 420100" />
            </el-form-item>
            <el-form-item label="层级">
                <el-select v-model="formData.level" placeholder="不选则按上级自动推导">
                    <el-option
                        v-for="item in levelOptions"
                        :key="item.value"
                        :label="item.label"
                        :value="item.value"
                    />
                </el-select>
            </el-form-item>
            <el-form-item label="排序">
                <el-input-number v-model="formData.sort" :min="0" :max="99999" />
            </el-form-item>
            <el-form-item label="热门">
                <el-switch v-model="formData.is_hot" :active-value="1" :inactive-value="0" />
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
import { apiSysCityAdd, apiSysCityEdit } from '@/api/sys/city'
import type { FormInstance } from 'element-plus'
import feedback from '@/utils/feedback'

const props = defineProps<{
    treeOptions: any[]
    levelOptions: { value: number; label: string }[]
}>()
const emit = defineEmits<{ (e: 'success'): void; (e: 'close'): void }>()

const visible = ref(false)
const saving = ref(false)
const mode = ref<'add' | 'edit'>('add')
const formRef = shallowRef<FormInstance>()

const initialData = () => ({
    id: 0,
    pid: 0 as any,
    name: '',
    code: '',
    level: '' as any,
    sort: 0,
    is_hot: 0,
    status: 1
})
const formData = reactive(initialData())

const rules = {
    name: [{ required: true, message: '请输入名称', trigger: 'blur' }]
}

const open = (type: 'add' | 'edit') => {
    mode.value = type
    visible.value = true
}

const setFormData = (data: any) => {
    Object.assign(formData, {
        id: data.id,
        pid: data.pid ?? 0,
        name: data.name,
        code: data.code,
        level: data.level,
        sort: data.sort,
        is_hot: data.is_hot,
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
        const params = { ...formData, pid: formData.pid || 0, level: formData.level || 0 }
        if (mode.value === 'add') {
            await apiSysCityAdd(params)
            feedback.msgSuccess('添加成功')
        } else {
            await apiSysCityEdit(params)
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
