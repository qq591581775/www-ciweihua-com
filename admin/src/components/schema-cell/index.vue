<template>
    <component :is="component" v-bind="bindings" v-on="listeners">
        <template v-if="showText">{{ text }}</template>
    </component>
</template>

<script setup lang="ts">
/**
 * Schema 表格单元格：按 column.type 分发渲染（对应 CRMEB `SchemaTableCell`）
 * 时间在本项目里已是格式化字符串，不做 CRMEB 那套秒级时间戳转换。
 */
import { ElImage, ElLink, ElSwitch, ElTag } from 'element-plus'
import { computed } from 'vue'

import { formatCellText, type SchemaColumn } from '@/utils/schema'

const props = defineProps<{
    column: SchemaColumn
    row: Record<string, any>
}>()

const emit = defineEmits<{
    (
        e: 'switch-change',
        payload: { column: SchemaColumn; row: Record<string, any>; value: any }
    ): void
}>()

const value = computed(() => props.row?.[props.column.prop])
const text = computed(() => formatCellText(props.column, props.row))
const showText = computed(() => !['image', 'switch'].includes(props.column.type || 'text'))

const component = computed<any>(() => {
    switch (props.column.type) {
        case 'tag':
            return ElTag
        case 'image':
            return value.value ? ElImage : 'span'
        case 'switch':
            return ElSwitch
        case 'link':
            return ElLink
        default:
            return 'span'
    }
})

const bindings = computed<Record<string, any>>(() => {
    switch (props.column.type) {
        case 'tag': {
            const conf = (props.column.map || {})[String(value.value ?? '')] || {}
            return { type: conf.theme || 'info', disableTransitions: true, size: 'small' }
        }
        case 'image':
            return {
                src: value.value,
                previewSrcList: [value.value],
                previewTeleported: true,
                hideOnClickModal: true,
                fit: 'cover',
                style: 'width:36px;height:36px;border-radius:4px'
            }
        case 'switch':
            return {
                modelValue: value.value,
                activeValue: props.column.onValue ?? 1,
                inactiveValue: props.column.offValue ?? 0
            }
        case 'link':
            return { type: 'primary', underline: false }
        default:
            return {}
    }
})

const onSwitchChange = () => {
    const on = props.column.onValue ?? 1
    const off = props.column.offValue ?? 0
    emit('switch-change', {
        column: props.column,
        row: props.row,
        value: value.value === on ? off : on
    })
}

const listeners = computed(() => (props.column.type === 'switch' ? { change: onSwitchChange } : {}))
</script>
