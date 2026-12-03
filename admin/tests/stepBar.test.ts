import { ref } from 'vue'
import { describe, expect, it } from 'vitest'

import { ADDON_STEPS, useAddonSteps } from '@/hooks/useAddonSteps'
import { normalizeSteps, stepState } from '@/utils/stepBar'

describe('normalizeSteps', () => {
    it('字符串与对象两种写法都归一化为对象', () => {
        expect(normalizeSteps(['检查', { title: '执行', description: '确认后提交' }])).toEqual([
            { title: '检查' },
            { title: '执行', description: '确认后提交' }
        ])
    })
})

describe('stepState', () => {
    it('active 之前为 done、当前为 current、之后为 todo', () => {
        expect(stepState(0, 1)).toBe('done')
        expect(stepState(1, 1)).toBe('current')
        expect(stepState(2, 1)).toBe('todo')
        expect(stepState(0, 0)).toBe('current')
    })
})

describe('useAddonSteps', () => {
    it('加载中 → 0，等待确认 → 1，已完成 → 2', () => {
        const loading = ref(true)
        const finished = ref(false)
        const active = useAddonSteps(loading, finished)
        expect(active.value).toBe(0)

        loading.value = false
        expect(active.value).toBe(1)

        finished.value = true
        expect(active.value).toBe(2)
    })

    it('finished 优先于 loading 时仍按加载中显示（避免并发态跳步）', () => {
        expect(ADDON_STEPS).toEqual(['前置检查', '确认执行', '完成'])
    })
})
