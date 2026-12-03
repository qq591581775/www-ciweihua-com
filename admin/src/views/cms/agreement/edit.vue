<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="900px"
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
                <el-form-item label="协议名称" prop="name">
                    <el-input
                        v-model="formData.name"
                        placeholder="如：用户协议、隐私协议"
                        clearable
                        maxlength="90"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="访问别名" prop="slug">
                    <el-input
                        v-model="formData.slug"
                        placeholder="如 user / privacy / register"
                        clearable
                        maxlength="64"
                    />
                    <div class="ml-3 text-tx-secondary">前台地址：/agreement/别名</div>
                </el-form-item>
                <el-form-item label="协议简介" prop="description">
                    <el-input
                        v-model="formData.description"
                        type="textarea"
                        :autosize="{ minRows: 3, maxRows: 5 }"
                        placeholder="展示在协议标题下方，可留空"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="协议图片" prop="image">
                    <material-picker v-model="formData.image" :limit="1" exclude-domain />
                    <div class="ml-3 text-tx-secondary">可选，用于分享封面</div>
                </el-form-item>
                <el-form-item label="协议正文" prop="content">
                    <editor class="flex-1" v-model="formData.content" height="420"></editor>
                </el-form-item>
                <el-form-item label="访问地址">
                    <span class="text-tx-secondary">
                        {{ formData.id ? `/web/agreement/${formData.slug}` : '保存后自动生成 /agreement/{slug}' }}
                    </span>
                </el-form-item>
                <el-form-item label="SEO标题" prop="seo_title">
                    <el-input v-model="formData.seo_title" placeholder="留空则使用协议名称" maxlength="255" />
                </el-form-item>
                <el-form-item label="SEO关键词" prop="seo_keywords">
                    <el-input v-model="formData.seo_keywords" placeholder="多个关键词用英文逗号分隔" maxlength="255" />
                </el-form-item>
                <el-form-item label="SEO描述" prop="seo_description">
                    <el-input
                        v-model="formData.seo_description"
                        type="textarea"
                        :autosize="{ minRows: 2, maxRows: 3 }"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="999999" />
                    <span class="ml-3 text-tx-secondary">值大排前</span>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <el-radio-group v-model="formData.status">
                        <el-radio v-for="item in statusOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="备注" prop="remark">
                    <el-input v-model="formData.remark" placeholder="仅后台可见" maxlength="255" />
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>

<script lang="ts" setup>
import type { FormInstance } from 'element-plus'
import { CmsCategoryTypeEnum } from '@/enums/appEnums'

import {
    apiCmsCategoryAdd,
    apiCmsCategoryDetail,
    apiCmsCategoryEdit
} from '@/api/cms/category'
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
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑协议' : '新增协议'))

const formData = reactive({
    id: '',
    name: '',
    slug: '',
    description: '',
    image: '',
    content: '',
    seo_title: '',
    seo_keywords: '',
    seo_description: '',
    sort: 0,
    status: 1,
    remark: ''
})

const rules = {
    name: [{ required: true, message: '请输入协议名称', trigger: ['blur'] }],
    slug: [
        { required: true, message: '请输入访问别名', trigger: ['blur'] },
        { pattern: /^[a-zA-Z0-9_-]+$/, message: '只能包含字母、数字、下划线和短横线', trigger: ['blur'] }
    ]
}

const resetForm = () => {
    Object.assign(formData, {
        id: '',
        name: '',
        slug: '',
        description: '',
        image: '',
        content: '',
        seo_title: '',
        seo_keywords: '',
        seo_description: '',
        sort: 0,
        status: 1,
        remark: ''
    })
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    // 协议固定 type=agreement、pid=0，永远不进入栏目树与资讯列表
    const payload = {
        pid: 0,
        name: formData.name,
        slug: formData.slug,
        type: CmsCategoryTypeEnum.AGREEMENT,
        image: formData.image,
        description: formData.description,
        content: formData.content,
        seo_title: formData.seo_title,
        seo_keywords: formData.seo_keywords,
        seo_description: formData.seo_description,
        sort: formData.sort,
        status: formData.status,
        remark: formData.remark
    }
    mode.value === 'edit'
        ? await apiCmsCategoryEdit({ ...payload, id: formData.id })
        : await apiCmsCategoryAdd(payload)
    popupRef.value?.close()
    emit('success')
}

const handleClose = () => {
    emit('close')
}

const open = (type = 'add') => {
    mode.value = type
    if (type === 'add') resetForm()
    popupRef.value?.open()
}

const setFormData = (data: Record<string, any>) => {
    for (const key in formData) {
        if (data[key] !== undefined && data[key] !== null) {
            //@ts-ignore
            formData[key] = data[key]
        }
    }
}

const getDetail = async (id: number) => {
    const detail = await apiCmsCategoryDetail({ id })
    setFormData(detail || {})
}

defineExpose({
    open,
    setFormData,
    getDetail
})
</script>
