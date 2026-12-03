<template>
    <div class="slide-verify" :style="{ width: `${width}px` }">
        <div class="slide-verify__panel" :style="panelStyle">
            <div
                v-for="(dot, index) in decorDots"
                :key="index"
                class="slide-verify__dot"
                :style="dot"
            ></div>
            <!-- 缺口：标记目标位置 -->
            <div class="slide-verify__gap" :style="gapStyle"></div>
            <!-- 拼图块：随拖动距离移动，背景与面板对齐 -->
            <div class="slide-verify__block" :style="blockStyle"></div>
            <transition name="slide-verify-tip">
                <span v-if="statusText" class="slide-verify__tip" :class="`is-${status}`">
                    {{ statusText }}
                </span>
            </transition>
            <button class="slide-verify__refresh" type="button" title="换一张" @click="refresh">
                <icon name="el-icon-RefreshRight" :size="16" />
            </button>
        </div>
        <div class="slide-verify__track">
            <div class="slide-verify__fill" :style="{ width: `${dragX + blockSize}px` }"></div>
            <span class="slide-verify__text">{{ explain }}</span>
            <div
                class="slide-verify__handle"
                :class="`is-${status}`"
                :style="{ left: `${dragX}px` }"
                @mousedown.prevent="onStart"
                @touchstart.prevent="onStart"
            >
                <icon name="el-icon-Right" :size="16" />
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
/**
 * 滑块拼图验证组件（纯前端）
 * 对应 CRMEB `verifition/VerifySlide`，去掉 ajCaptcha 接口、crypto-js、iconfont 与 localStorage uuid，
 * 仅保留「拖动拼图块到缺口 → 校验偏差 → 通过/失败重置」的交互，父页面通过 @success 决定后续动作。
 */
import { computed, onBeforeUnmount, ref } from 'vue'

import {
    clampDrag,
    isPuzzlePassed,
    puzzleBackground,
    type PuzzlePosition,
    randomPuzzle
} from '@/utils/slideVerify'

interface Props {
    width?: number
    height?: number
    blockSize?: number
    tolerance?: number
    explain?: string
    disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    width: 310,
    height: 155,
    blockSize: 42,
    tolerance: 8,
    explain: '向右滑动完成验证',
    disabled: false
})

const emit = defineEmits<{
    (e: 'success', puzzle: PuzzlePosition): void
    (e: 'fail'): void
    (e: 'refresh'): void
}>()

const puzzle = ref<PuzzlePosition>(randomPuzzle(props.width, props.height, props.blockSize))
const dragX = ref(0)
const status = ref<'idle' | 'success' | 'error'>('idle')
let dragging = false
let startX = 0

const maxDrag = computed(() => props.width - props.blockSize)
const background = computed(() => puzzleBackground(puzzle.value.hue))
const panelStyle = computed(() => ({
    height: `${props.height}px`,
    backgroundImage: background.value
}))
const gapStyle = computed(() => ({
    left: `${puzzle.value.x}px`,
    top: `${puzzle.value.y}px`,
    width: `${props.blockSize}px`,
    height: `${props.blockSize}px`
}))
const blockStyle = computed(() => ({
    left: `${dragX.value}px`,
    top: `${puzzle.value.y}px`,
    width: `${props.blockSize}px`,
    height: `${props.blockSize}px`,
    backgroundImage: background.value,
    backgroundSize: `${props.width}px ${props.height}px`,
    backgroundPosition: `-${puzzle.value.x}px -${puzzle.value.y}px`
}))
const statusText = computed(() =>
    status.value === 'success' ? '验证通过' : status.value === 'error' ? '验证失败，请重试' : ''
)

// 背景上的装饰圆点，让每次图案不至于是一整块纯色
const decorDots = computed(() => {
    const { hue } = puzzle.value
    return [0, 1, 2].map((index) => ({
        left: `${24 + ((hue + index * 73) % (props.width - 80))}px`,
        top: `${18 + ((hue + index * 41) % (props.height - 70))}px`,
        background: `hsla(${(hue + index * 60) % 360}, 80%, 92%, 0.35)`
    }))
})

const pointX = (event: MouseEvent | TouchEvent): number =>
    'touches' in event ? (event.touches[0]?.clientX ?? 0) : (event as MouseEvent).clientX

const onMove = (event: MouseEvent | TouchEvent) => {
    if (!dragging) return
    dragX.value = clampDrag(pointX(event) - startX, maxDrag.value)
}

const removeListeners = () => {
    window.removeEventListener('mousemove', onMove)
    window.removeEventListener('mouseup', onEnd)
    window.removeEventListener('touchmove', onMove)
    window.removeEventListener('touchend', onEnd)
}

const onEnd = () => {
    if (!dragging) return
    dragging = false
    removeListeners()
    if (isPuzzlePassed(dragX.value, puzzle.value.x, props.tolerance)) {
        status.value = 'success'
        emit('success', puzzle.value)
        return
    }
    status.value = 'error'
    emit('fail')
    window.setTimeout(() => refresh(), 600)
}

const onStart = (event: MouseEvent | TouchEvent) => {
    if (props.disabled || status.value === 'success') return
    dragging = true
    startX = pointX(event) - dragX.value
    window.addEventListener('mousemove', onMove)
    window.addEventListener('mouseup', onEnd)
    window.addEventListener('touchmove', onMove)
    window.addEventListener('touchend', onEnd)
}

const refresh = () => {
    puzzle.value = randomPuzzle(props.width, props.height, props.blockSize)
    dragX.value = 0
    status.value = 'idle'
    emit('refresh')
}

onBeforeUnmount(removeListeners)
defineExpose({ refresh })
</script>

<style scoped lang="scss">
.slide-verify {
    @apply select-none;
    font-size: 13px;

    &__panel {
        @apply relative overflow-hidden rounded;
        background-size: cover;
    }

    &__dot {
        @apply absolute rounded-full;
        width: 46px;
        height: 46px;
    }

    &__gap {
        @apply absolute rounded-lg;
        border: 1px solid rgba(255, 255, 255, 0.85);
        background: rgba(0, 0, 0, 0.28);
        box-shadow: inset 0 0 8px rgba(0, 0, 0, 0.35);
    }

    &__block {
        @apply absolute rounded-lg;
        border: 2px solid #fff;
        box-shadow: 0 0 8px rgba(0, 0, 0, 0.35);
    }

    &__tip {
        @apply absolute left-0 right-0 bottom-0 text-center text-xs;
        padding: 4px 0;
        color: #fff;

        &.is-success {
            background: rgba(103, 194, 58, 0.85);
        }
        &.is-error {
            background: rgba(245, 108, 108, 0.85);
        }
    }

    &__refresh {
        @apply absolute flex items-center justify-center border-none bg-transparent cursor-pointer;
        top: 6px;
        right: 6px;
        width: 26px;
        height: 26px;
        color: #fff;
    }

    &__track {
        @apply relative flex items-center overflow-hidden;
        height: 40px;
        margin-top: 8px;
        border: 1px solid var(--el-border-color);
        border-radius: 4px;
        background: var(--el-fill-color-light);
    }

    &__fill {
        @apply absolute left-0 top-0 bottom-0;
        background: color-mix(in srgb, var(--el-color-primary) 22%, transparent);
        border-right: 1px solid var(--el-color-primary);
    }

    &__text {
        @apply w-full text-center;
        color: var(--el-text-color-secondary);
    }

    &__handle {
        @apply absolute top-0 bottom-0 flex items-center justify-center cursor-grab;
        width: 42px;
        background: #fff;
        border-right: 1px solid var(--el-border-color);
        color: var(--el-text-color-regular);

        &.is-success {
            color: var(--el-color-success);
        }
        &.is-error {
            color: var(--el-color-danger);
        }
        &:active {
            cursor: grabbing;
        }
    }
}
</style>
