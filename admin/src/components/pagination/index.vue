<template>
    <div class="pagination">
        <el-pagination
            v-bind="props"
            :pager-count="5"
            v-model:currentPage="pager.page"
            v-model:pageSize="pager.size"
            :page-sizes="pageSizes"
            :layout="layout"
            :total="pager.count"
            :hide-on-single-page="false"
            @size-change="sizeChange"
            @current-change="pageChange"
        ></el-pagination>
    </div>
</template>

<script lang="ts" setup>
interface Props {
    modelValue?: Record<string, any>
    pageSizes?: number[]
    layout?: string
}
const props = withDefaults(defineProps<Props>(), {
    modelValue: () => ({}),
    pageSizes: () => [15, 20, 30, 40],
    layout: 'total, sizes, prev, pager, next, jumper'
})

const emit = defineEmits<{
    (event: 'change'): void
    (event: 'update:modelValue', value: any): void
}>()

const pager = computed({
    get() {
        return props.modelValue
    },
    set(value) {
        emit('update:modelValue', value)
    }
})

const lastPage = ref(Number(props.modelValue?.page) || 1)
const lastSize = ref(Number(props.modelValue?.size) || 15)

const sizeChange = (size: number) => {
    if (size === lastSize.value) {
        return
    }
    lastSize.value = size
    pager.value.page = 1
    lastPage.value = 1
    emit('change')
}
const pageChange = (page: number) => {
    if (page === lastPage.value) {
        return
    }
    lastPage.value = page
    emit('change')
}
</script>
