<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            title="回复留言"
            :async="true"
            width="600px"
            @confirm="handleSubmit"
            @close="handleClose"
        >
            <el-descriptions :column="1" border class="mb-4">
                <el-descriptions-item label="留言人">{{ current.name }}</el-descriptions-item>
                <el-descriptions-item label="联系方式">{{ current.contact }}</el-descriptions-item>
                <el-descriptions-item label="留言内容">{{ current.content }}</el-descriptions-item>
                <el-descriptions-item v-if="current.reply" label="上次回复">
                    {{ current.reply }}
                </el-descriptions-item>
            </el-descriptions>
            <el-form class="ls-form" ref="formRef" :rules="rules" :model="formData" label-width="80px">
                <el-form-item label="回复内容" prop="reply">
                    <el-input
                        v-model="formData.reply"
                        type="textarea"
                        :autosize="{ minRows: 4, maxRows: 8 }"
                        placeholder="请输入回复内容"
                        maxlength="500"
                        show-word-limit
                    />
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiCmsGuestbookReply } from '@/api/cms/guestbook'
import Popup from '@/components/popup/index.vue'

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const current = reactive({ id: '', name: '', contact: '', content: '', reply: '' })
const formData = reactive({ reply: '' })

const rules = {
    reply: [{ required: true, message: '请输入回复内容', trigger: ['blur'] }]
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    await apiCmsGuestbookReply({ id: current.id, reply: formData.reply })
    popupRef.value?.close()
    emit('success')
}

const handleClose = () => {
    emit('close')
}

const open = (row: any) => {
    current.id = row.id
    current.name = row.name
    current.contact = row.contact
    current.content = row.content
    current.reply = row.reply || ''
    formData.reply = row.reply || ''
    popupRef.value?.open()
}

defineExpose({ open })
</script>
