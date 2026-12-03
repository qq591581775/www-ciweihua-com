<template>
    <el-radio-group
        :model-value="modelValue ?? undefined"
        :size="size"
        :disabled="disabled"
        @change="onChange"
    >
        <el-radio-button
            v-for="(item, index) in shortcuts"
            :key="item.text"
            :value="index"
            @click="onPick(index)"
        >
            {{ item.text }}
        </el-radio-button>
    </el-radio-group>
</template>

<script setup lang="ts">
/**
 * 日期快捷单选组
 *
 * 借鉴 CRMEB `dateRadio` 的交互，但改为本项目的数据契约：
 * - 快捷项来自 utils/dateShortcuts（与 daterange-picker 的 shortcuts 同一真源）
 * - 选中后直接 emit 格式化好的 [开始, 结束]，父页面只需写入查询参数
 * - 支持再次点击取消（clearable），取消时 emit null，父页面清空时间条件
 * - 不使用 CRMEB 私有的 formatDate/`@input`/`type="button"` 等失效写法
 */
import type { DateShortcut } from '@/utils/dateShortcuts'
import { DATE_SHORTCUTS, DEFAULT_DATE_FORMAT, resolveShortcut } from '@/utils/dateShortcuts'

interface Props {
    modelValue?: number | null
    shortcuts?: DateShortcut[]
    format?: string
    clearable?: boolean
    size?: 'large' | 'default' | 'small'
    disabled?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: null,
    shortcuts: () => DATE_SHORTCUTS,
    format: DEFAULT_DATE_FORMAT,
    clearable: true,
    size: 'small',
    disabled: false
})

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void
    (e: 'change', range: [string, string] | null): void
}>()

const onChange = (value: unknown) => {
    const index = Number(value)
    if (!Number.isInteger(index)) return
    emit('update:modelValue', index)
    emit('change', resolveShortcut(index, props.format, props.shortcuts))
}

// Element Plus 的单选按钮再次点击不会触发 change，这里单独处理「取消选中」
const onPick = (index: number) => {
    if (props.clearable && props.modelValue === index) {
        emit('update:modelValue', null)
        emit('change', null)
    }
}
</script>
