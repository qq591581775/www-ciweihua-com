<template>
    <el-date-picker
        v-model="content"
        type="datetimerange"
        range-separator="-"
        start-placeholder="开始时间"
        end-placeholder="结束时间"
        value-format="YYYY-MM-DD HH:mm:ss"
        clearable
        :shortcuts="shortcuts"
    ></el-date-picker>
</template>

<script lang="ts" setup>
import type { DateShortcut } from '@/utils/dateShortcuts'
import { DATE_SHORTCUTS } from '@/utils/dateShortcuts'

const props = withDefaults(
    defineProps<{
        startTime?: string
        endTime?: string
        /** 允许页面覆盖快捷项；默认与 date-radio 共用 utils/dateShortcuts 的唯一真源 */
        shortcuts?: DateShortcut[]
    }>(),
    {
        startTime: '',
        endTime: '',
        shortcuts: () => DATE_SHORTCUTS
    }
)
const emit = defineEmits(['update:startTime', 'update:endTime'])

const content = computed<any>({
    get: () => {
        return [props.startTime, props.endTime]
    },
    set: (value: Event | any) => {
        if (value === null) {
            emit('update:startTime', '')
            emit('update:endTime', '')
        } else {
            emit('update:startTime', value[0])
            emit('update:endTime', value[1])
        }
    }
})
</script>
