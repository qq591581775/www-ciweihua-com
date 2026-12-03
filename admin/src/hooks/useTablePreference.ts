import { ref, watch } from 'vue'

export type TableSize = 'large' | 'default' | 'small'

export interface ColumnOption {
    key: string
    label: string
    visible: boolean
}

/**
 * 列表页表格偏好（列显隐 + 密度）的读取与持久化。
 *
 * 键名由 config/storageKeys 提供，每页一组，避免串扰；
 * 直接读写 localStorage，不经过 utils/cache（后者会加 like_admin_ 前缀并包一层过期信息）。
 */
export function useTablePreference(
    columnStoreKey: string,
    sizeStoreKey: string,
    columns: ColumnOption[]
) {
    const tableSize = ref<TableSize>('default')
    const columnOptions = ref<ColumnOption[]>(columns)

    try {
        const savedSize = localStorage.getItem(sizeStoreKey)
        if (savedSize === 'large' || savedSize === 'default' || savedSize === 'small') {
            tableSize.value = savedSize
        }
        const savedColumns = localStorage.getItem(columnStoreKey)
        if (savedColumns) {
            const map = JSON.parse(savedColumns)
            columnOptions.value.forEach((col) => {
                if (typeof map[col.key] === 'boolean') col.visible = map[col.key]
            })
        }
    } catch {}

    watch(
        columnOptions,
        () => {
            const map: Record<string, boolean> = {}
            columnOptions.value.forEach((col) => {
                map[col.key] = col.visible
            })
            localStorage.setItem(columnStoreKey, JSON.stringify(map))
        },
        { deep: true }
    )

    // 表格密度由 list-toolbar 的 v-model:density 控制，变化时持久化
    watch(tableSize, (size) => localStorage.setItem(sizeStoreKey, size))

    return { tableSize, columnOptions }
}
