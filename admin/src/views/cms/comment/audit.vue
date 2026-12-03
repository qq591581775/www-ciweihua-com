<template>
    <el-dialog v-model="visible" title="评论审核" width="640px" destroy-on-close>
        <div v-loading="loading">
            <el-form label-width="100px">
                <el-form-item label="用户">{{ rec.username || '-' }}</el-form-item>
                <el-form-item label="文章">{{ rec.article_title || '-' }}</el-form-item>
                <el-form-item label="评论内容">
                    <!-- 评论正文按纯文本展示：后台全站不渲染富文本，避免把用户提交的 HTML 灌进管理端 -->
                    <div class="cms-comment-content">{{ rec.content || '-' }}</div>
                </el-form-item>
                <el-form-item label="评论时间">{{ rec.create_time || '-' }}</el-form-item>
                <el-form-item label="评论IP">{{ rec.ip || '-' }}</el-form-item>

                <el-form-item label="审核结果">
                    <!-- 可判的只有「已通过 / 已驳回」：待审核是用户提交后的初始态，不是审核员能判出的结果 -->
                    <el-radio-group v-model="form.audit_status">
                        <el-radio v-for="item in verdictOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item v-if="form.audit_status === CmsAuditStatusEnum.REJECTED" label="驳回原因" required>
                    <el-input
                        v-model="form.audit_remark"
                        type="textarea"
                        :rows="3"
                        :maxlength="255"
                        class="cms-comment-control"
                        placeholder="请填写驳回原因"
                    />
                </el-form-item>
            </el-form>
        </div>
        <template #footer>
            <el-button @click="visible = false">取消</el-button>
            <el-button type="primary" :loading="submitting" @click="submit">确定</el-button>
        </template>
    </el-dialog>
</template>
<script lang="ts" setup name="cmsCommentAudit">
import {
    apiCmsCommentAudit,
    apiCmsCommentDetail,
    apiCmsCommentOptions
} from '@/api/cms/comment'
import { CmsAuditStatusEnum } from '@/enums/appEnums'
import feedback from '@/utils/feedback'

const props = defineProps<{ show: boolean; id: number }>()
const emit = defineEmits(['update:show', 'success'])

const visible = computed({
    get: () => props.show,
    set: (val: boolean) => emit('update:show', val)
})

const loading = ref(false)
const submitting = ref(false)
const auditOptions = ref<any[]>([])
const rec = reactive<Record<string, any>>({})
const form = reactive<{ audit_status: number; audit_remark: string }>({
    audit_status: CmsAuditStatusEnum.PASSED,
    audit_remark: ''
})

const verdictOptions = computed(() =>
    auditOptions.value.filter((item) => CmsAuditStatusEnum.PENDING !== Number(item.value))
)

const getOptions = async () => {
    if (auditOptions.value.length) return
    const options = await apiCmsCommentOptions()
    auditOptions.value = options?.audit_status || []
}

const load = async () => {
    loading.value = true
    try {
        const data = await apiCmsCommentDetail({ id: props.id })
        Object.keys(rec).forEach((key) => delete rec[key])
        Object.assign(rec, data || {})
        // 已判过的再开弹窗时跟着当前状态走，不一律给成「通过」；意见回填便于在原话上改
        const status = Number(rec.audit_status)
        form.audit_status = CmsAuditStatusEnum.PENDING === status ? CmsAuditStatusEnum.PASSED : status
        form.audit_remark = String(rec.audit_remark ?? '')
        getOptions()
    } finally {
        loading.value = false
    }
}

watch(
    () => props.show,
    (val) => {
        if (val) load()
    }
)

const submit = async () => {
    if (
        CmsAuditStatusEnum.REJECTED === form.audit_status &&
        '' === form.audit_remark.trim()
    ) {
        feedback.msgError('请填写驳回原因')
        return
    }
    submitting.value = true
    try {
        await apiCmsCommentAudit({
            id: props.id,
            audit_status: form.audit_status,
            audit_remark: form.audit_remark
        })
        emit('update:show', false)
        emit('success')
    } finally {
        submitting.value = false
    }
}
</script>
<style scoped>
/* 驳回原因与其余后台审核弹窗同宽（360px），且必须压掉 flex-grow：
   el-textarea 的根节点在 el-form-item__content 这个 flex 容器里会被拉满剩余宽度 */
.el-form :deep(.cms-comment-control) {
    width: 360px;
    flex-grow: 0;
}
.cms-comment-content {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 4px;
    line-height: 1.6;
    white-space: pre-wrap;
    word-break: break-all;
    max-height: 200px;
    overflow-y: auto;
}
</style>
