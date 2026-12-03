import { describe, expect, it } from 'vitest'

import {
    clampDrag,
    isPuzzlePassed,
    puzzleBackground,
    randomPuzzle
} from '@/utils/slideVerify'

describe('randomPuzzle', () => {
    it('注入固定随机数时缺口落在可拖动范围内', () => {
        const puzzle = randomPuzzle(310, 155, 42, () => 0.5)
        expect(puzzle.x).toBeGreaterThanOrEqual(42)
        expect(puzzle.x).toBeLessThanOrEqual(310 - 42 - 10)
        expect(puzzle.y).toBeGreaterThanOrEqual(10)
        expect(puzzle.y).toBeLessThanOrEqual(155 - 42 - 10)
        expect(puzzle.hue).toBe(180)
    })

    it('极小画布也不会产生负数或越界坐标', () => {
        const puzzle = randomPuzzle(60, 50, 42, () => 1)
        expect(puzzle.x).toBeGreaterThanOrEqual(0)
        expect(puzzle.y).toBeGreaterThanOrEqual(0)
        expect(puzzle.x + 42).toBeLessThanOrEqual(60)
        expect(puzzle.y + 42).toBeLessThanOrEqual(50)
    })
})

describe('isPuzzlePassed', () => {
    it('偏差在容差内通过，超出则失败', () => {
        expect(isPuzzlePassed(100, 100, 8)).toBe(true)
        expect(isPuzzlePassed(108, 100, 8)).toBe(true)
        expect(isPuzzlePassed(92, 100, 8)).toBe(true)
        expect(isPuzzlePassed(109, 100, 8)).toBe(false)
        expect(isPuzzlePassed(100, 100, 0)).toBe(true)
    })
})

describe('clampDrag', () => {
    it('限制在 0 到最大拖动距离之间', () => {
        expect(clampDrag(-10, 268)).toBe(0)
        expect(clampDrag(999, 268)).toBe(268)
        expect(clampDrag(120, 268)).toBe(120)
    })
})

describe('puzzleBackground', () => {
    it('生成按色相变化的渐变背景', () => {
        expect(puzzleBackground(120)).toContain('hsl(120')
        expect(puzzleBackground(120)).not.toBe(puzzleBackground(240))
    })
})
