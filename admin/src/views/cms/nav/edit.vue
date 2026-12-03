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
                label-width="100px"
            >
                <el-form-item label="导航位置" prop="position">
                    <el-radio-group v-model="formData.position">
                        <el-radio value="header">头部导航</el-radio>
                        <el-radio value="footer">底部导航</el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="类型" prop="type">
                    <el-radio-group v-model="formData.type" :disabled="formData.position === 'header'">
                        <el-radio value="link">链接</el-radio>
                        <el-radio value="group">分组</el-radio>
                    </el-radio-group>
                    <div class="form-tip">底部分组用于「产品与服务」这类栏目标题，分组下再挂链接。</div>
                </el-form-item>
                <el-form-item
                    v-if="formData.position === 'footer' && formData.type === 'link'"
                    label="所属分组"
                    prop="pid"
                >
                    <el-select v-model="formData.pid" placeholder="不选则为底部独立链接" clearable>
                        <el-option
                            v-for="item in parentOptions"
                            :key="item.id"
                            :label="item.name"
                            :value="item.id"
                        />
                    </el-select>
                </el-form-item>
                <el-form-item label="名称" prop="name">
                    <el-input
                        v-model="formData.name"
                        placeholder="如：首页、产品、服务条款"
                        clearable
                        maxlength="60"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item v-if="formData.type === 'link'" label="链接地址" prop="url">
                    <el-input
                        v-model="formData.url"
                        placeholder="站内路径如 /news，或 https:// 开头的完整链接"
                        clearable
                    />
                </el-form-item>
                <el-form-item label="图标" prop="icon">
                    <el-input
                        v-model="formData.icon"
                        placeholder="可选，如 el-icon-HomeFilled"
                        clearable
                        maxlength="60"
                    />
                </el-form-item>
                <el-form-item label="打开方式" prop="target">
                    <el-radio-group v-model="formData.target">
                        <el-radio value="_self">当前窗口</el-radio>
                        <el-radio value="_blank">新窗口</el-radio>
                    </el-radio-group>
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

import { apiCmsNavAdd, apiCmsNavEdit, apiCmsNavLists } from '@/api/cms/nav'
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
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑导航' : '新增导航'))
const parentOptions = ref<any[]>([])

const defaultForm = () => ({
    id: '',
    position: 'header',
    pid: 0 as number | string,
    type: 'link',
    name: '',
    url: '',
    icon: '',
    target: '_self',
    sort: 0,
    status: 1
})

const formData = reactive(defaultForm())

const rules = {
    position: [{ required: true, message: '请选择导航位置', trigger: ['change'] }],
    type: [{ required: true, message: '请选择类型', trigger: ['change'] }],
    name: [{ required: true, message: '请输入导航名称', trigger: ['blur'] }],
    url: [
        {
            validator: (_rule: any, value: string, callback: any) => {
                if (formData.type === 'link' && !String(value || '').trim()) {
                    callback(new Error('请填写链接地址'))
                    return
                }
                callback()
            },
            trigger: ['blur']
        }
    ]
}

const loadParents = async () => {
    parentOptions.value = []
    if (formData.position !== 'footer') {
        formData.pid = 0
        return
    }
    const res: any = await apiCmsNavLists({ position: 'footer', type: 'group' })
    parentOptions.value = (res?.lists || []).filter(
        (item: any) => Number(item.pid) === 0 && item.type === 'group' && item.id !== formData.id
    )
}

watch(
    () => formData.position,
    () => {
        if (formData.position === 'header') {
            formData.type = 'link'
            formData.pid = 0
        }
        loadParents()
    }
)

watch(
    () => formData.type,
    () => {
        if (formData.type === 'group') {
            formData.url = ''
            formData.pid = 0
            formData.target = '_self'
        }
    }
)

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = {
        position: formData.position,
        pid: formData.position === 'footer' ? Number(formData.pid || 0) : 0,
        type: formData.type,
        name: formData.name,
        url: formData.type === 'group' ? '' : formData.url,
        icon: formData.icon,
        target: formData.target,
        sort: formData.sort,
        status: formData.status
    }
    mode.value === 'edit'
        ? await apiCmsNavEdit({ ...payload, id: formData.id })
        : await apiCmsNavAdd(payload)
    popupRef.value?.close()
    emit('success')
}

const handleClose = () => {
    emit('close')
}

const open = (type = 'add') => {
    mode.value = type
    if (type === 'add') {
        Object.assign(formData, defaultForm())
    }
    loadParents()
    popupRef.value?.open()
}

const setFormData = async (data: Record<any, any>) => {
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            //@ts-ignore
            formData[key] = key === 'pid' ? Number(data[key]) : data[key]
        }
    }
    await loadParents()
}

defineExpose({
    open,
    setFormData
})
</script>
<style lang="scss" scoped>
.form-tip {
    width: 100%;
    color: var(--el-text-color-secondary);
    font-size: 12px;
    line-height: 1.5;
}
</style>
