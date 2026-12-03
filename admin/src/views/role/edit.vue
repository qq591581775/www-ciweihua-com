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
            <el-form ref="formRef" :model="formData" label-width="84px" :rules="rules">
                <!-- ID：仅编辑时显示，不可编辑 -->
                <el-form-item v-if="mode == 'edit'" label="ID">
                    <el-input :model-value="formData.id" disabled />
                </el-form-item>
                <el-form-item label="名称" prop="name">
                    <el-input
                        v-model="formData.name"
                        placeholder="请输入名称"
                        clearable
                    />
                </el-form-item>
                <!-- 上级角色：顶级不选；编辑时排除自身及全部子级，防止循环引用 -->
                <el-form-item label="上级角色" prop="pid">
                    <el-select
                        v-model="formData.pid"
                        class="flex-1"
                        placeholder="顶级角色"
                        clearable
                    >
                        <el-option
                            v-for="item in parentOptions"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <el-switch v-model="formData.status" :active-value="1" :inactive-value="0" />
                </el-form-item>
                <el-form-item label="备注" prop="desc">
                    <el-input
                        v-model="formData.desc"
                        type="textarea"
                        :autosize="{ minRows: 4, maxRows: 6 }"
                        placeholder="请输入备注"
                        maxlength="128"
                        show-word-limit
                    />
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiRoleAdd, apiRoleAll, apiRoleEdit } from '@/api/admin/role'
import Popup from '@/components/popup/index.vue'

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => {
    return mode.value == 'edit' ? '编辑角色' : '新增角色'
})
const formData = reactive({
    id: '',
    name: '',
    desc: '',
    pid: 0,
    status: 1,
    menu_id: []
})

// 全部角色：候选上级角色来源；编辑时排除自身及子级
const roleOptions = ref<any[]>([])
const disabledRoleIds = ref<number[]>([])
const parentOptions = computed(() => roleOptions.value.filter((item) => !disabledRoleIds.value.includes(item.id)))

const rules = {
    name: [
        {
            required: true,
            message: '请输入名称',
            trigger: ['blur']
        }
    ]
}

// 收集某角色的所有后代 id（含自身），用于上级选择排除
const collectDescendantIds = (roles: any[], rootId: number): number[] => {
    const result = [rootId]
    const walk = (id: number) => {
        roles.forEach((role) => {
            if (Number(role.pid) === id) {
                result.push(role.id)
                walk(role.id)
            }
        })
    }
    walk(rootId)
    return result
}

const loadRoleOptions = async () => {
    const data = await apiRoleAll()
    roleOptions.value = data || []
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    mode.value == 'edit' ? await apiRoleEdit(formData) : await apiRoleAdd(formData)
    popupRef.value?.close()
    emit('success')
}

const handleClose = () => {
    emit('close')
}

const open = async (type = 'add') => {
    mode.value = type
    disabledRoleIds.value = []
    await loadRoleOptions()
    popupRef.value?.open()
}

const setFormData = (data: Record<string, unknown>) => {
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            ;(formData as Record<string, unknown>)[key] = data[key]
        }
    }
    // 编辑时排除自身及全部子级，防止选成上下级循环
    if (formData.id) {
        disabledRoleIds.value = collectDescendantIds(roleOptions.value, Number(formData.id))
    }
}

defineExpose({
    open,
    setFormData
})
</script>
