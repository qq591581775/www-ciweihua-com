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
                label-width="80px"
            >
                <el-form-item label="分组名称" prop="name">
                    <el-input
                        class="ls-input"
                        v-model="formData.name"
                        placeholder="请输入分组名称"
                        clearable
                        maxlength="50"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="9999" />
                    <span class="ml-3 text-tx-secondary">值大排前，用户列表的下拉也按这个顺序排</span>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <!-- 取值与文案来自后端 StatusEnum（user.group/options），和列表的 status_desc 同源 -->
                    <el-radio-group v-model="formData.status">
                        <el-radio v-for="item in statusOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="备注" prop="remark">
                    <el-input
                        v-model="formData.remark"
                        type="textarea"
                        :autosize="{ minRows: 4, maxRows: 6 }"
                        placeholder="请输入备注"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiUserGroupAdd, apiUserGroupEdit } from '@/api/user/group'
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
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑分组' : '新增分组'))

const formData = reactive({
    id: '',
    name: '',
    sort: 0,
    status: 1,
    remark: ''
})

const rules = {
    name: [{ required: true, message: '请输入分组名称', trigger: ['blur'] }],
    status: [{ required: true, message: '请选择状态', trigger: ['change'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        name: formData.name,
        sort: formData.sort,
        status: formData.status,
        remark: formData.remark
    }
    // 新增不带 id：编辑场景的 id 还要过 checkUserGroup 校验存在性，空值会被拦
    mode.value === 'edit' ? await apiUserGroupEdit({ ...payload, id: formData.id }) : await apiUserGroupAdd(payload)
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
