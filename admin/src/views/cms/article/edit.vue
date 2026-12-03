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
            <el-form class="ls-form" ref="formRef" :rules="rules" :model="formData" label-width="100px">
                <el-form-item label="所属栏目" prop="cid">
                    <!-- 隐藏栏目置灰：文章挂得上去，但新发文不该选它 -->
                    <el-tree-select
                        class="flex-1"
                        v-model="formData.cid"
                        :data="tree"
                        node-key="id"
                        :props="{ label: 'name', disabled: 'disabled' }"
                        :default-expand-all="true"
                        check-strictly
                        placeholder="请选择所属栏目"
                    />
                </el-form-item>
                <el-form-item label="文章标题" prop="title">
                    <el-input
                        class="ls-input"
                        v-model="formData.title"
                        placeholder="请输入文章标题"
                        clearable
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="访问别名" prop="slug">
                    <el-input
                        class="ls-input"
                        v-model="formData.slug"
                        placeholder="产品详情使用，如 enterprise-collaboration-platform"
                        clearable
                        maxlength="160"
                    />
                    <div class="form-tips">仅小写字母、数字和连字符；留空则详情继续使用 ID。产品建议填写</div>
                </el-form-item>
                <el-form-item label="作者" prop="author">
                    <el-input
                        class="ls-input"
                        v-model="formData.author"
                        placeholder="请输入作者"
                        clearable
                        maxlength="60"
                    />
                </el-form-item>
                <el-form-item label="发布时间" prop="publish_time">
                    <el-date-picker
                        v-model="formData.publish_time"
                        type="datetime"
                        value-format="YYYY-MM-DD HH:mm:ss"
                        :placeholder="publishTimePlaceholder"
                    />
                    <span class="ml-3 text-tx-secondary">{{ publishTimeHint }}</span>
                </el-form-item>
                <el-form-item label="文章配图" prop="image">
                    <material-picker v-model="formData.image" :limit="1" exclude-domain />
                </el-form-item>
                <el-form-item label="文章简介" prop="description">
                    <el-input
                        v-model="formData.description"
                        type="textarea"
                        :autosize="{ minRows: 2, maxRows: 4 }"
                        placeholder="列表页摘要，留空则前台不展示"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
                <el-form-item label="跳转链接" prop="link_url">
                    <el-input
                        class="ls-input"
                        v-model="formData.link_url"
                        placeholder="填了则前台点标题直接跳这个地址"
                        clearable
                        maxlength="255"
                    />
                    <div class="form-tips">没写协议头的会自动补 https://；留空即正常进文章详情</div>
                </el-form-item>
                <el-form-item label="标志">
                    <!-- 三个开关的取值就是后端 YesNoEnum（1 是 / 0 否），文案在 cms.article/options 的 yes_no 里 -->
                    <div class="flex items-center flex-wrap gap-x-6 gap-y-2">
                        <el-switch
                            v-model="formData.is_top"
                            :active-value="1"
                            :inactive-value="0"
                            active-text="置顶"
                        />
                        <el-switch
                            v-model="formData.is_recommend"
                            :active-value="1"
                            :inactive-value="0"
                            active-text="推荐"
                        />
                        <el-switch
                            v-model="formData.is_comment"
                            :active-value="1"
                            :inactive-value="0"
                            active-text="允许评论"
                        />
                    </div>
                </el-form-item>
                <el-form-item label="正文" prop="content">
                    <editor class="flex-1" v-model="formData.content" height="500"></editor>
                </el-form-item>
                <el-form-item label="排序" prop="sort">
                    <el-input-number v-model="formData.sort" :min="0" :max="999999" />
                    <span class="ml-3 text-tx-secondary">值大排前，只影响同栏目内的顺序</span>
                </el-form-item>
                <el-form-item label="虚拟浏览量" prop="click_virtual">
                    <el-input-number v-model="formData.click_virtual" :min="0" :max="99999999" />
                    <span v-if="mode === 'edit'" class="ml-3 text-tx-secondary">
                        这篇实际浏览 {{ clickActual }} 次（前台累加，不可改），前台展示的是两者之和
                    </span>
                </el-form-item>
                <el-form-item label="状态" prop="status">
                    <el-radio-group v-model="formData.status" @change="handleStatusChange">
                        <el-radio v-for="item in statusOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                    <div class="form-tips">
                        草稿只存在后台；已发布但发布时间晚于当前时间，会自动转为定时发布。
                    </div>
                </el-form-item>
                <el-divider content-position="left">SEO</el-divider>
                <el-form-item label="SEO标题" prop="seo_title">
                    <el-input
                        class="ls-input"
                        v-model="formData.seo_title"
                        placeholder="留空则用文章标题"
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
                        placeholder="留空则用文章简介"
                        maxlength="255"
                        show-word-limit
                    />
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup name="cmsArticleEdit">
import type { FormInstance } from 'element-plus'

import { apiCmsArticleAdd, apiCmsArticleDetail, apiCmsArticleEdit } from '@/api/cms/article'
import MaterialPicker from '@/components/material/picker.vue'
import Popup from '@/components/popup/index.vue'

interface DictOption {
    value: number
    label: string
    color: string
}

defineProps<{
    tree: any[]
    statusOptions: DictOption[]
}>()

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
const popupTitle = computed(() => (mode.value === 'edit' ? '编辑文章' : '新增文章'))

const formData = reactive<Record<string, any>>({
    id: '',
    cid: '' as string | number,
    title: '',
    slug: '',
    description: '',
    image: '',
    content: '',
    author: '',
    link_url: '',
    is_top: 0,
    is_recommend: 0,
    is_comment: 1,
    seo_title: '',
    seo_keywords: '',
    seo_description: '',
    publish_time: '',
    click_virtual: 0,
    sort: 0,
    status: 1
})

// click_actual 只有前台在累加，编辑表单不收这一栏（后端 writeData 也不接），这里只拿来给管理员看
const clickActual = ref(0)

const formatDateTime = (date: Date) => {
    const pad = (value: number) => String(value).padStart(2, '0')

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`
}

const defaultScheduleTime = () => formatDateTime(new Date(Date.now() + 60 * 60 * 1000))

const publishTimePlaceholder = computed(() =>
    3 === Number(formData.status) ? '请选择晚于当前时间的发布时间' : '留空则发布时填充当前时间'
)

const publishTimeHint = computed(() => {
    if (3 === Number(formData.status)) {
        return '到点后自动转为已发布，前台到时间才可见'
    }
    if (2 === Number(formData.status)) {
        return '草稿不会进入前台，发布时间可以留空'
    }
    return '前台列表按这一栏排；填未来时间会自动转为定时发布'
})

const handleStatusChange = (value: string | number) => {
    if (3 === Number(value) && !formData.publish_time) {
        formData.publish_time = defaultScheduleTime()
    }
    nextTick(() => formRef.value?.clearValidate('publish_time'))
}

const validatePublishTime = (_rule: any, value: string, callback: (error?: Error) => void) => {
    if (3 !== Number(formData.status)) {
        callback()
        return
    }
    if (!value) {
        callback(new Error('定时发布请选择发布时间'))
        return
    }
    const timestamp = new Date(String(value).replace(/-/g, '/')).getTime()
    if (Number.isNaN(timestamp) || timestamp <= Date.now()) {
        callback(new Error('定时发布时间需晚于当前时间'))
        return
    }
    callback()
}

const rules = {
    cid: [{ required: true, message: '请选择所属栏目', trigger: ['change'] }],
    title: [{ required: true, message: '请输入文章标题', trigger: ['blur'] }],
    slug: [
        {
            pattern: /^$|^[a-z0-9]+(?:-[a-z0-9]+)*$/,
            message: '访问别名只能使用小写字母、数字和连字符',
            trigger: ['blur']
        }
    ],
    status: [{ required: true, message: '请选择状态', trigger: ['change'] }],
    publish_time: [{ validator: validatePublishTime, trigger: ['change', 'blur'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    const payload = { ...formData }
    if (mode.value === 'edit') {
        await apiCmsArticleEdit(payload)
    } else {
        delete payload.id
        await apiCmsArticleAdd(payload)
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
    clickActual.value = Number(data.click_actual ?? 0)
}

// 列表不带正文，编辑时按 id 取详情补齐
const getDetail = async (id: number | string) => {
    const data = await apiCmsArticleDetail({ id })
    if (data?.id) setFormData(data)
}

defineExpose({
    open,
    setFormData,
    getDetail
})
</script>
