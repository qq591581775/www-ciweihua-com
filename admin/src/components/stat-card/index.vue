<template>
    <div class="stat-card" :class="`stat-card--${tone}`">
        <div v-if="icon" class="stat-card__icon">
            <icon :name="icon" :size="24" />
        </div>
        <div class="stat-card__main">
            <div class="stat-card__label">{{ label }}</div>
            <div class="stat-card__value">{{ displayValue }}</div>
            <div v-if="total !== undefined && total !== null" class="stat-card__extra">
                总：{{ displayStatValue(total) }}
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
/**
 * 统计卡片：对应 CRMEB `cards/cards.vue`
 * 用 Element Plus 主题变量替代其硬编码的 5 组色值，用本项目的 <icon> 替代 iconfont，
 * 列数交给父级的 grid（statGridStyle），组件自身不感知布局。
 */
import { computed } from 'vue'

import type { StatTone } from '@/utils/statCard'
import { displayStatValue, statTone } from '@/utils/statCard'

interface Props {
    label: string
    value?: string | number | null
    total?: string | number | null
    icon?: string
    tone?: StatTone
    /** 未显式指定 tone 时按序号循环配色 */
    index?: number
}

const props = withDefaults(defineProps<Props>(), {
    value: null,
    total: undefined,
    icon: '',
    tone: undefined,
    index: 0
})

const tone = computed<StatTone>(() => props.tone ?? statTone(props.index))
const displayValue = computed(() => displayStatValue(props.value))
</script>

<style scoped lang="scss">
.stat-card {
    --stat-color: var(--el-color-primary);
    @apply flex items-center gap-4 rounded p-4;
    border: 1px solid var(--el-border-color-lighter);
    background: var(--el-bg-color);

    &--primary {
        --stat-color: var(--el-color-primary);
    }
    &--success {
        --stat-color: var(--el-color-success);
    }
    &--warning {
        --stat-color: var(--el-color-warning);
    }
    &--danger {
        --stat-color: var(--el-color-danger);
    }
    &--info {
        --stat-color: var(--el-color-info);
    }

    &__icon {
        @apply flex items-center justify-center shrink-0 rounded-full;
        width: 48px;
        height: 48px;
        color: var(--stat-color);
        background: color-mix(in srgb, var(--stat-color) 14%, transparent);
    }

    &__main {
        @apply min-w-0 flex-1;
    }

    &__label {
        @apply text-sm;
        color: var(--el-text-color-secondary);
    }

    &__value {
        @apply text-3xl font-semibold leading-tight;
        color: var(--el-text-color-primary);
    }

    &__extra {
        @apply text-xs mt-1;
        color: var(--el-text-color-secondary);
    }
}
</style>
