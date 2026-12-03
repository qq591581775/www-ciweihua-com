<template>
    <el-dialog
        v-model="visible"
        :title="title"
        width="760px"
        append-to-body
        destroy-on-close
        @closed="reset"
    >
        <div class="image-cropper">
            <div class="image-cropper__stage">
                <vue-cropper
                    ref="cropperRef"
                    :img="source"
                    :output-size="1"
                    output-type="png"
                    :auto-crop="true"
                    :auto-crop-width="cropSize"
                    :auto-crop-height="cropSize"
                    :fixed="fixed"
                    :fixed-number="ratio"
                    :center-box="true"
                    :can-move="true"
                    :can-move-box="true"
                    :info="false"
                    mode="contain"
                    @real-time="onRealTime"
                />
            </div>
            <div class="image-cropper__side">
                <div class="image-cropper__preview">
                    <img v-if="preview" :src="preview" alt="裁剪预览" />
                    <span v-else class="image-cropper__placeholder">预览</span>
                </div>
                <div class="image-cropper__tools">
                    <el-button size="small" @click="chooseFile">选择图片</el-button>
                    <el-button size="small" @click="zoom(1)">放大</el-button>
                    <el-button size="small" @click="zoom(-1)">缩小</el-button>
                    <el-button size="small" @click="rotate(-1)">左转</el-button>
                    <el-button size="small" @click="rotate(1)">右转</el-button>
                </div>
                <p class="image-cropper__tip">{{ tip }}</p>
            </div>
        </div>
        <input
            ref="fileInput"
            class="image-cropper__file"
            type="file"
            accept="image/*"
            @change="onFileChange"
        />
        <template #footer>
            <el-button @click="visible = false">取消</el-button>
            <el-button type="primary" :loading="uploading" :disabled="!source" @click="confirm">
                确定并上传
            </el-button>
        </template>
    </el-dialog>
</template>

<script setup lang="ts">
/**
 * 图片裁剪上传：对应 CRMEB `cropperImg`
 * - 去掉其 iconfont 按钮、console.log、私有 @/api/setting，改用本项目 <icon>/请求封装
 * - 裁剪结果经 utils/upload 走统一 axios 通道上传，父页面通过 @success 拿到响应
 * - 上传函数可注入（便于测试或对接其它文件接口）
 */
import 'vue-cropper/dist/index.css'

import { computed, ref, watch } from 'vue'
import { VueCropper } from 'vue-cropper'

import feedback from '@/utils/feedback'
import { dataUrlToFile, uploadImage } from '@/utils/upload'

interface Props {
    modelValue: boolean
    /** 初始图片地址，可留空由用户选择本地图片 */
    src?: string
    title?: string
    /** 固定裁剪比例，默认 1:1（头像） */
    ratio?: [number, number]
    fixed?: boolean
    cropSize?: number
    tip?: string
    upload?: (file: File) => Promise<any>
}

const props = withDefaults(defineProps<Props>(), {
    src: '',
    title: '图片裁剪',
    ratio: () => [1, 1],
    fixed: true,
    cropSize: 200,
    tip: '支持 jpg / jpeg / png，拖动选区后点击「确定并上传」',
    upload: undefined
})

const emit = defineEmits<{
    (e: 'update:modelValue', value: boolean): void
    (e: 'success', response: any): void
    (e: 'error', error: unknown): void
}>()

const visible = computed({
    get: () => props.modelValue,
    set: (value: boolean) => emit('update:modelValue', value)
})

const cropperRef = ref<any>(null)
const fileInput = ref<HTMLInputElement | null>(null)
const source = ref(props.src)
const preview = ref('')
const uploading = ref(false)

watch(
    () => props.src,
    (value) => {
        source.value = value
    }
)

const chooseFile = () => fileInput.value?.click()

const onFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement
    const file = input.files?.[0]
    input.value = ''
    if (!file) return
    if (!file.type.startsWith('image/')) {
        feedback.msgError('请选择图片文件')
        return
    }
    const reader = new FileReader()
    reader.onload = () => {
        source.value = String(reader.result ?? '')
    }
    reader.readAsDataURL(file)
}

// vue-cropper 的 realTime 事件只通知「画面变了」，预览图仍要主动取一次裁剪结果
const onRealTime = () => {
    cropperRef.value?.getCropData?.((dataUrl: string) => {
        preview.value = dataUrl
    })
}

const zoom = (step: number) => cropperRef.value?.changeScale?.(step)
const rotate = (direction: number) =>
    direction < 0 ? cropperRef.value?.rotateLeft?.() : cropperRef.value?.rotateRight?.()

const confirm = () => {
    const cropper = cropperRef.value
    if (!cropper?.getCropData) return
    cropper.getCropData(async (dataUrl: string) => {
        uploading.value = true
        try {
            const file = dataUrlToFile(dataUrl, 'crop')
            preview.value = dataUrl
            const response = await (props.upload || uploadImage)(file)
            emit('success', response)
            visible.value = false
        } catch (error) {
            emit('error', error)
        } finally {
            uploading.value = false
        }
    })
}

const reset = () => {
    source.value = props.src
    preview.value = ''
    uploading.value = false
}
</script>

<style scoped lang="scss">
.image-cropper {
    @apply flex gap-4;

    &__stage {
        @apply flex-1 min-w-0;
        height: 320px;
        background: var(--el-fill-color-light);
    }

    &__side {
        @apply flex flex-col items-center shrink-0;
        width: 200px;
    }

    &__preview {
        @apply flex items-center justify-center overflow-hidden rounded-full;
        width: 160px;
        height: 160px;
        background: var(--el-fill-color);

        img {
            @apply w-full h-full object-cover;
        }
    }

    &__placeholder {
        @apply text-sm;
        color: var(--el-text-color-placeholder);
    }

    &__tools {
        @apply flex flex-wrap justify-center gap-2 mt-4;
    }

    &__tip {
        @apply text-xs mt-3 text-center;
        color: var(--el-text-color-secondary);
    }

    &__file {
        display: none;
    }
}
</style>
