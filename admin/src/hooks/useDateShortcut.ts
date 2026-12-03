import { ref, watch } from 'vue'

/**
 * 列表页「快捷时间」联动
 *
 * date-radio 只负责产出字符串区间，具体写入哪两个查询参数、以及用哪种方式重新拉列表
 * （usePaging 的 resetPage / 树表的 applyFilter）由页面决定，逻辑统一收敛在这里。
 */
export function useDateShortcut(
    params: Record<string, any>,
    submit: () => void,
    keys: [string, string] = ['create_time_start', 'create_time_end']
) {
    const [startKey, endKey] = keys
    const shortcutIndex = ref<number | null>(null)

    /** 写入查询参数；range 为 null 表示取消快捷选择，清空时间条件 */
    const applyShortcut = (range: [string, string] | null) => {
        params[startKey] = range?.[0] ?? ''
        params[endKey] = range?.[1] ?? ''
    }

    const handleDateShortcut = (range: [string, string] | null) => {
        applyShortcut(range)
        submit()
    }

    // 时间条件被「重置」或手动清空时，取消快捷项高亮，避免出现「选中近 7 天但没有时间条件」
    watch(
        () => [params[startKey], params[endKey]],
        ([start, end]) => {
            if (!start && !end) shortcutIndex.value = null
        }
    )

    return { shortcutIndex, applyShortcut, handleDateShortcut }
}
