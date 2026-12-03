import { nextTick, reactive } from 'vue'
import { describe, expect, it, vi } from 'vitest'

import { useDateShortcut } from '@/hooks/useDateShortcut'

describe('useDateShortcut', () => {
    it('把区间写入查询参数并触发重新查询', () => {
        const params = reactive({ create_time_start: '', create_time_end: '' })
        const submit = vi.fn()
        const { handleDateShortcut } = useDateShortcut(params, submit)

        handleDateShortcut(['2026-11-01 00:00:00', '2026-11-07 23:59:59'])

        expect(params.create_time_start).toBe('2026-11-01 00:00:00')
        expect(params.create_time_end).toBe('2026-11-07 23:59:59')
        expect(submit).toHaveBeenCalledTimes(1)
    })

    it('取消选择时清空时间条件', () => {
        const params = reactive({ create_time_start: 'a', create_time_end: 'b' })
        const { handleDateShortcut } = useDateShortcut(params, () => {})

        handleDateShortcut(null)

        expect(params.create_time_start).toBe('')
        expect(params.create_time_end).toBe('')
    })

    it('时间条件被重置后自动取消高亮', async () => {
        const params = reactive({ create_time_start: '', create_time_end: '' })
        const { shortcutIndex, applyShortcut } = useDateShortcut(params, () => {})
        shortcutIndex.value = 2
        applyShortcut(['a', 'b'])
        await nextTick()
        expect(shortcutIndex.value).toBe(2)

        params.create_time_start = ''
        params.create_time_end = ''
        await nextTick()
        expect(shortcutIndex.value).toBeNull()
    })

    it('可指定自定义的起止字段名', () => {
        const params = reactive({ update_time_start: '', update_time_end: '' })
        const { applyShortcut } = useDateShortcut(params, () => {}, [
            'update_time_start',
            'update_time_end'
        ])

        applyShortcut(['start', 'end'])

        expect(params.update_time_start).toBe('start')
        expect(params.update_time_end).toBe('end')
    })
})
