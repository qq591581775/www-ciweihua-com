import { describe, expect, it } from 'vitest'

import { displayStatValue, statGridStyle, STAT_TONES, statTone } from '@/utils/statCard'

describe('statTone', () => {
    it('按 5 色循环', () => {
        expect(STAT_TONES).toHaveLength(5)
        expect(statTone(0)).toBe('primary')
        expect(statTone(4)).toBe('info')
        expect(statTone(5)).toBe('primary')
        expect(statTone(9)).toBe('info')
    })

    it('负序号也能安全取模', () => {
        expect(statTone(-1)).toBe('info')
        expect(statTone(-5)).toBe('primary')
    })
})

describe('statGridStyle', () => {
    it('使用 auto-fit 自适应列数', () => {
        expect(statGridStyle(4).gridTemplateColumns).toBe('repeat(auto-fit, minmax(180px, 1fr))')
        expect(statGridStyle(2, 240).gridTemplateColumns).toBe('repeat(auto-fit, minmax(240px, 1fr))')
    })
})

describe('displayStatValue', () => {
    it('0 与字符串数值是有效值', () => {
        expect(displayStatValue(0)).toBe('0')
        expect(displayStatValue('128')).toBe('128')
    })

    it('空值统一显示为 -', () => {
        expect(displayStatValue(null)).toBe('-')
        expect(displayStatValue(undefined)).toBe('-')
        expect(displayStatValue('')).toBe('-')
    })
})
