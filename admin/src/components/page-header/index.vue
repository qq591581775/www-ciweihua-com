<template>
    <div class="page-header">
        <div class="page-header__main">
            <a v-if="back" class="page-header__back" href="#" @click.prevent="goBack">
                <icon name="el-icon-ArrowLeft" :size="14" />
                <span>{{ backText }}</span>
            </a>
            <span class="page-header__title">{{ title }}</span>
            <span v-if="description" class="page-header__desc">
                <icon name="el-icon-InfoFilled" :size="14" />
                {{ description }}
            </span>
        </div>
        <div class="page-header__extra">
            <slot />
            <el-button v-if="cancelText" @click="cancel">{{ cancelText }}</el-button>
        </div>
    </div>
</template>

<script setup lang="ts">
/**
 * 页头：对应 CRMEB `pagesHeader`
 * - 返回按钮支持 router.back() 或指定路径；父页面可用 @back 完全接管
 * - 右侧「取消」按钮统一由 cancelText 渲染，默认行为同样是返回上一页
 * - 图标改用本项目的 <icon>，颜色用 Element Plus 主题变量，不依赖 CRMEB 的 --prev-* 私有变量
 */
import { getCurrentInstance } from 'vue'
import { useRouter } from 'vue-router'

interface Props {
    title: string
    description?: string
    /** true = 返回上一页；字符串 = 跳到指定路径 */
    back?: boolean | string
    backText?: string
    /** 传入即渲染右侧取消按钮，父页面可用 @cancel 接管 */
    cancelText?: string
}

const props = withDefaults(defineProps<Props>(), {
    description: '',
    back: false,
    backText: '返回',
    cancelText: ''
})

const emit = defineEmits<{
    (e: 'back'): void
    (e: 'cancel'): void
}>()

// emit 声明过的监听器不会出现在 attrs 里，需从 vnode.props 判断父页面是否接管
const instance = getCurrentInstance()
const hasListener = (key: 'onBack' | 'onCancel') =>
    Boolean((instance?.vnode.props as Record<string, unknown> | null)?.[key])
const router = useRouter()

const goBack = () => {
    emit('back')
    if (hasListener('onBack')) return
    if (typeof props.back === 'string') {
        router.push(props.back)
    } else {
        router.back()
    }
}

const cancel = () => {
    emit('cancel')
    if (!hasListener('onCancel')) router.back()
}
</script>

<style scoped lang="scss">
.page-header {
    @apply flex items-center justify-between gap-4;

    &__main {
        @apply flex items-center flex-wrap gap-3 min-w-0;
    }

    &__back {
        @apply inline-flex items-center gap-1 no-underline shrink-0;
        color: var(--el-text-color-regular);
        font-size: 14px;

        &::after {
            content: '';
            width: 1px;
            height: 14px;
            margin-left: 12px;
            background: var(--el-border-color);
        }

        &:hover {
            color: var(--el-color-primary);
        }
    }

    &__title {
        @apply font-medium;
        color: var(--el-text-color-primary);
    }

    &__desc {
        @apply inline-flex items-center gap-1 text-xs;
        color: var(--el-text-color-secondary);
    }

    &__extra {
        @apply flex items-center gap-2 shrink-0;
    }
}
</style>
