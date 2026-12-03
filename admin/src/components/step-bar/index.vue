<template>
    <div class="step-bar">
        <div
            v-for="(item, index) in items"
            :key="`${item.title}-${index}`"
            class="step-bar__item"
            :class="`is-${stepState(index, active)}`"
            :role="clickable ? 'button' : undefined"
            @click="onPick(index)"
        >
            <div class="step-bar__dot">
                <icon v-if="index < active" name="el-icon-Check" :size="14" />
                <span v-else>{{ index + 1 }}</span>
            </div>
            <div class="step-bar__text">
                <span class="step-bar__title">{{ item.title }}</span>
                <span v-if="item.description" class="step-bar__desc">{{ item.description }}</span>
            </div>
            <div v-if="index < items.length - 1" class="step-bar__line"></div>
        </div>
    </div>
</template>

<script setup lang="ts">
/**
 * 步骤条：对应 CRMEB `steps`
 * 连接线用 flex:1 自适应（原实现 switch 缺 break，所有步数都渲染成 100px），
 * 支持点击回退到已完成的步骤，状态判断抽到 utils/stepBar 便于单测。
 */
import { computed } from 'vue'

import type { StepItem } from '@/utils/stepBar'
import { normalizeSteps, stepState } from '@/utils/stepBar'

interface Props {
    steps: (string | StepItem)[]
    active?: number
    clickable?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    active: 0,
    clickable: false
})

const emit = defineEmits<{
    (e: 'change', index: number): void
}>()

const items = computed(() => normalizeSteps(props.steps))

const onPick = (index: number) => {
    if (props.clickable && index < props.active) emit('change', index)
}
</script>

<style scoped lang="scss">
.step-bar {
    @apply flex items-center w-full;

    &__item {
        @apply flex items-center min-w-0;
        flex: 1;

        &:last-child {
            flex: 0 0 auto;
        }
    }

    &__dot {
        @apply flex items-center justify-center shrink-0 rounded-full;
        width: 28px;
        height: 28px;
        border: 1px solid var(--el-border-color);
        color: var(--el-text-color-secondary);
        background: var(--el-bg-color);
        font-size: 13px;
    }

    &__text {
        @apply flex flex-col ml-2 shrink-0;
    }

    &__title {
        @apply whitespace-nowrap;
        font-size: 14px;
        color: var(--el-text-color-secondary);
    }

    &__desc {
        @apply text-xs;
        color: var(--el-text-color-placeholder);
    }

    &__line {
        @apply mx-4;
        flex: 1;
        height: 1px;
        min-width: 24px;
        background: var(--el-border-color-lighter);
    }

    .is-done {
        .step-bar__dot {
            color: #fff;
            border-color: var(--el-color-primary);
            background: var(--el-color-primary);
        }
        .step-bar__title {
            color: var(--el-text-color-regular);
        }
        .step-bar__line {
            background: var(--el-color-primary);
        }
    }

    .is-current {
        .step-bar__dot {
            color: #fff;
            border-color: var(--el-color-primary);
            background: var(--el-color-primary);
        }
        .step-bar__title {
            @apply font-medium;
            color: var(--el-text-color-primary);
        }
    }

    .is-todo[role='button'] {
        cursor: default;
    }

    .is-done[role='button'] {
        cursor: pointer;
    }
}
</style>
