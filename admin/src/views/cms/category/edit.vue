<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="760px"
            @confirm="handleSubmit"
            @close="handleClose"
        >
            <el-form class="ls-form" ref="formRef" :rules="rules" :model="formData" label-width="90px">
                <el-form-item label="上级栏目" prop="pid">
                    <el-tree-select
                        class="flex-1"
                        v-model="formData.pid"
                        :data="parentOptions"
                        node-key="id"
                        :props="{ label: 'name' }"
                        :default-expand-all="true"
                        check-strictly
                        placeholder="请选择上级栏目"
                    />
                    <div class="form-tips">
                        <!-- 自己不在这份候选里：后端会直接拒「上级栏目不能是自己/自己的子栏目」 -->
                        选「顶级栏目」即独立成一级；编辑时不会列出自己和自己的下级，避免把树绕成环
                    </div>
                </el-form-item>
                <el-form-item label="栏目名称" prop="name">
                    <el-input
                        class="ls-input"
                        v-model="formData.name"
                        placeholder="请输入栏目名称"
                        clearable
                        maxlength="90"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="栏目图标" prop="icon">
                    <el-input
                        class="ls-input"
                        v-model="formData.icon"
                        placeholder="如 🤖 ⚖️ 📰，可留空"
                        clearable
                        maxlength="32"
                    />
                    <div class="form-tips">emoji 或图标名；前台导航按此展示栏目图标，留空即不显示</div>
                </el-form-item>
                <el-form-item label="栏目类型" prop="type">
                    <!-- 取值与文案来自后端 CmsCategoryTypeEnum（cms.category/options）；类型决定下面露哪几栏 -->
                    <el-radio-group v-model="formData.type">
                        <el-radio v-for="item in typeOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item
                    v-if="CmsCategoryTypeEnum.EXTERNAL === formData.type"
                    label="链接地址"
                    prop="link_url"
                    required
                >
                    <el-input
                        class="ls-input"
                        v-model="formData.link_url"
                        placeholder="https:// 开头的地址，也可填站内相对路径"
                        clearable
                        maxlength="255"
                    />
                    <div class="form-tips">没写协议头的会自动补 https://；前台直接新窗口打开</div>
                </el-form-item>
                <el-form-item label="栏目图片" prop="image">
                    <material-picker v-model="formData.image" :limit="1" exclude-domain />
                </el-form-item>
                <el-form-item label="栏目描述" prop="description">
                    <el-input
                        v-model="formData.description"
                        type="textarea"
                        :autosize="{ minRows: 2, maxRows: 4 }"
                        placeholder="请输入栏目描述"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item
                    label="访问别名"
                    prop="slug"
                    :required="CmsCategoryTypeEnum.AGREEMENT === formData.type"
                >
                    <el-input
                        class="ls-input"
                        v-model="formData.slug"
                        placeholder="如 user / privacy / register"
                        clearable
                        maxlength="64"
                    />
                    <div class="form-tips">
                        栏目在 URL 里的那一段，如 sites / news；协议页前台地址为 /web/agreement/{别名}。只能包含字母、数字、下划线和短横线
                    </div>
                </el-form-item>
                <el-form-item
                    v-if="
                        CmsCategoryTypeEnum.SINGLE === formData.type ||
                        CmsCategoryTypeEnum.AGREEMENT === formData.type
                    "
                    :label="CmsCategoryTypeEnum.AGREEMENT === formData.type ? '协议正文' : '单页正文'"
                    prop="content"
                >
                    <editor class="flex-1" v-model="formData.content" height="400"></editor>
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="999999" />
                    <span class="ml-3 text-tx-secondary">值大排前，同级之间比大小</span>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <!-- 取值与文案来自后端 CmsStatusEnum（cms.category/options），和列表的 status_desc 同源 -->
                    <el-radio-group v-model="formData.status">
                        <el-radio v-for="item in statusOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="头部菜单" prop="is_nav">
                    <!-- 只管导航：关掉后前台头部不出现这一项，栏目页本身照常能访问 -->
                    <el-switch v-model="formData.is_nav" :active-value="1" :inactive-value="0" />
                    <span class="ml-3 text-tx-secondary">关掉后不出现在前台头部菜单，页面仍可访问</span>
                </el-form-item>
                <el-form-item label="备注" prop="remark">
                    <el-input
                        v-model="formData.remark"
                        type="textarea"
                        :autosize="{ minRows: 2, maxRows: 4 }"
                        placeholder="仅后台可见，给同事说明这个栏目是做什么的"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-divider content-position="left">SEO</el-divider>
                <el-form-item label="SEO标题" prop="seo_title">
                    <el-input
                        class="ls-input"
                        v-model="formData.seo_title"
                        placeholder="留空则用栏目名称"
                        clearable
                        maxlength="255"
                    />
                </el-form-item>
                <el-form-item label="SEO关键词" prop="seo_keywords">
                    <el-input
                        class="ls-input"
                        v-model="formData.seo_keywords"
                        placeholder="多个关键词用英文逗号分隔"
                        clearable
                        maxlength="255"
                    />
                </el-form-item>
                <el-form-item label="SEO描述" prop="seo_description">
                    <el-input
                        v-model="formData.seo_description"
                        type="textarea"
                        :autosize="{ minRows: 2, maxRows: 4 }"
                        placeholder="留空则用栏目描述"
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

import { CmsCategoryTypeEnum } from '@/enums/appEnums'
import { apiCmsCategoryAdd, apiCmsCategoryDetail, apiCmsCategoryEdit } from '@/api/cms/category'
import MaterialPicker from '@/components/material/picker.vue'
import Popup from '@/components/popup/index.vue'

interface DictOption {
    value: number | string
    label: string
    color: string
}

const props = defineProps<{
    typeOptions: DictOption[]
    statusOptions: DictOption[]
    tree: any[]
}>()

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑栏目' : '新增栏目'))

const formData = reactive<Record<string, any>>({
    id: '',
    pid: 0,
    name: '',
    icon: '',
    type: CmsCategoryTypeEnum.NORMAL,
    image: '',
    description: '',
    link_url: '',
    slug: '',
    content: '',
    seo_title: '',
    seo_keywords: '',
    seo_description: '',
    sort: 0,
    status: 1,
    is_nav: 1,
    remark: ''
})

const rules = {
    name: [{ required: true, message: '请输入栏目名称', trigger: ['blur'] }],
    type: [{ required: true, message: '请选择栏目类型', trigger: ['change'] }],
    status: [{ required: true, message: '请选择状态', trigger: ['change'] }],
    link_url: [
        {
            required: true,
            message: '外部链接栏目须填写链接地址',
            trigger: ['blur']
        }
    ],
    slug: [
        {
            validator: (_rule: any, value: string, callback: (error?: Error) => void) => {
                if (!value) {
                    if (CmsCategoryTypeEnum.AGREEMENT === formData.type) {
                        return callback(new Error('协议页面须填写访问别名'))
                    }
                    return callback()
                }
                if (!/^[a-zA-Z0-9_-]+$/.test(value)) {
                    return callback(new Error('只能包含字母、数字、下划线和短横线'))
                }
                callback()
            },
            trigger: ['blur']
        }
    ]
}

// 「顶级栏目」是 pid=0 那一项；编辑时把自己连同一整棵子树从候选里摘掉
const parentOptions = computed(() => {
    const children = mode.value === 'edit' ? prune(props.tree, Number(formData.id)) : props.tree
    return [{ id: 0, name: '顶级栏目', children }]
})

const prune = (nodes: any[], id: number): any[] =>
    nodes
        .filter((node) => Number(node.id) !== id)
        .map((node) => ({ ...node, children: prune(node.children || [], id) }))

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload: Record<string, any> = { ...formData }
    // 正文只有单页与协议栏有意义：其余类型的 content 后端直接落 NULL，前端也不用回传一坨 HTML
    if (
        CmsCategoryTypeEnum.SINGLE !== formData.type &&
        CmsCategoryTypeEnum.AGREEMENT !== formData.type
    ) {
        delete payload.content
    }
    if (mode.value === 'edit') {
        await apiCmsCategoryEdit(payload)
    } else {
        delete payload.id
        await apiCmsCategoryAdd(payload)
    }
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

const setFormData = (data: Record<any, any>) => {
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            //@ts-ignore
            formData[key] = data[key]
        }
    }
}

// 列表不带单页正文，编辑时按 id 取详情补齐
const getDetail = async (id: number | string) => {
    const data = await apiCmsCategoryDetail({ id })
    if (data?.id) setFormData(data)
}

defineExpose({
    open,
    setFormData,
    getDetail
})
</script>
