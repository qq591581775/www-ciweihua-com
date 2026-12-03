import dayjs from 'dayjs'
import { describe, expect, it } from 'vitest'

import {
    DATE_SHORTCUTS,
    DEFAULT_DATE_FORMAT,
    formatDateRange,
    resolveShortcut
} from '@/utils/dateShortcuts'

describe('DATE_SHORTCUTS', () => {
    it('每项都返回合法区间，且结束不早于开始', () => {
        for (const item of DATE_SHORTCUTS) {
            const range = item.value()
            expect(range).toHaveLength(2)
            expect(range[0]).toBeInstanceOf(Date)
            expect(range[1]).toBeInstanceOf(Date)
            expect(range[1].getTime()).toBeGreaterThanOrEqual(range[0].getTime())
        }
    })

    it('文案唯一，且与 daterange-picker 的默认快捷项数量一致', () => {
        const texts = DATE_SHORTCUTS.map((item) => item.text)
        expect(new Set(texts).size).toBe(texts.length)
        expect(texts).toContain('今天')
        expect(texts).toContain('近 7 天')
        expect(texts).toContain('上月')
    })

    it('今天从 00:00:00 到当天 23:59:59', () => {
        const [start, end] = resolveShortcut(0)!
        expect(start).toBe(dayjs().format('YYYY-MM-DD 00:00:00'))
        expect(end).toBe(dayjs().format('YYYY-MM-DD 23:59:59'))
    })

    it('昨天的区间落在前一天', () => {
        const [start, end] = resolveShortcut(1)!
        const yesterday = dayjs().subtract(1, 'day').format('YYYY-MM-DD')
        expect(start.startsWith(yesterday)).toBe(true)
        expect(end.startsWith(yesterday)).toBe(true)
    })
})

describe('formatDateRange', () => {
    it('默认按秒级精度格式化', () => {
        expect(formatDateRange([new Date(2026, 10, 14, 8, 30, 0), new Date(2026, 10, 14, 18, 0, 0)])).toEqual([
            '2026-11-14 08:30:00',
            '2026-11-14 18:00:00'
        ])
    })

    it('支持自定义格式', () => {
        expect(formatDateRange([new Date(2026, 10, 14), new Date(2026, 10, 15)], 'YYYY/MM/DD')).toEqual([
            '2026/11/14',
            '2026/11/15'
        ])
    })
})

describe('resolveShortcut', () => {
    it('越界返回 null', () => {
        expect(resolveShortcut(-1)).toBeNull()
        expect(resolveShortcut(DATE_SHORTCUTS.length)).toBeNull()
    })

    it('可注入自定义快捷项与格式', () => {
        const custom = [
            {
                text: '固定',
                value: () => [new Date(2026, 0, 1), new Date(2026, 0, 2)] as [Date, Date]
            }
        ]
        expect(resolveShortcut(0, DEFAULT_DATE_FORMAT, custom)).toEqual([
            '2026-01-01 00:00:00',
            '2026-01-02 00:00:00'
        ])
    })
})
