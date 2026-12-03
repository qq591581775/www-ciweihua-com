import { describe, expect, it, vi } from 'vitest'

import {
    actionColumnWidth,
    buildInitialQuery,
    formatCellText,
    isActionVisible,
    normalizeColumns,
    type SchemaColumn
} from '@/utils/schema'
import { needsConfirm, runAction } from '@/utils/schemaAction'

const column = (type: SchemaColumn['type'], extra: Partial<SchemaColumn> = {}): SchemaColumn => ({
    prop: 'value',
    label: '值',
    type,
    ...extra
})

describe('normalizeColumns', () => {
    it('未声明 type 的列默认 text', () => {
        expect(normalizeColumns([{ prop: 'a', label: 'A' }])[0].type).toBe('text')
        expect(normalizeColumns([column('tag')])[0].type).toBe('tag')
    })
})

describe('formatCellText', () => {
    it('空值统一为 -，0 是有效数值', () => {
        expect(formatCellText(column('text'), { value: null })).toBe('-')
        expect(formatCellText(column('text'), { value: '' })).toBe('-')
        expect(formatCellText(column('text'), { value: 0 })).toBe('0')
    })

    it('数值千分位、金额两位小数、日期截断', () => {
        expect(formatCellText(column('number'), { value: 1234567 })).toBe('1,234,567')
        expect(formatCellText(column('amount'), { value: '12.5' })).toBe('¥12.50')
        expect(formatCellText(column('date'), { value: '2026-11-14 10:20:30' })).toBe('2026-11-14')
        expect(formatCellText(column('datetime'), { value: '2026-11-14 10:20:30' })).toBe(
            '2026-11-14 10:20:30'
        )
    })

    it('tag 走 map，空字符串也是合法映射键', () => {
        const col = column('tag', {
            map: { '1': { label: '启用' }, '': { label: '未设置' } }
        })
        expect(formatCellText(col, { value: 1 })).toBe('启用')
        expect(formatCellText(col, { value: '' })).toBe('未设置')
        expect(formatCellText(col, { value: 9 })).toBe('9')
    })

    it('自定义 formatter 优先级最高', () => {
        const col = column('text', { formatter: (value) => `#${value}` })
        expect(formatCellText(col, { value: 'a' })).toBe('#a')
    })

    it('非法数字不产生 NaN', () => {
        expect(formatCellText(column('number'), { value: 'abc' })).toBe('abc')
        expect(formatCellText(column('amount'), { value: 'abc' })).toBe('abc')
    })
})

describe('isActionVisible', () => {
    const row = { status: 1, count: 5, remark: '' }

    it('未声明条件时始终显示', () => {
        expect(isActionVisible({ action: 'a', label: 'A' }, row)).toBe(true)
    })

    it('eq / neq / gt / empty / not_empty 全部满足才显示', () => {
        expect(
            isActionVisible(
                {
                    action: 'a',
                    label: 'A',
                    visible: [
                        { field: 'status', value: 1 },
                        { field: 'count', value: 3, op: 'gt' },
                        { field: 'remark', op: 'empty' }
                    ]
                },
                row
            )
        ).toBe(true)
        expect(isActionVisible({ action: 'a', label: 'A', visible: [{ field: 'status', value: 0 }] }, row)).toBe(
            false
        )
        expect(
            isActionVisible({ action: 'a', label: 'A', visible: [{ field: 'remark', op: 'not_empty' }] }, row)
        ).toBe(false)
    })
})

describe('actionColumnWidth', () => {
    it('空操作列给最小宽度，操作越多越宽', () => {
        expect(actionColumnWidth([])).toBe(100)
        expect(actionColumnWidth([{ action: 'a', label: '编辑' }])).toBeGreaterThanOrEqual(100)
        expect(
            actionColumnWidth([
                { action: 'a', label: '编辑' },
                { action: 'b', label: '删除' }
            ])
        ).toBeGreaterThan(actionColumnWidth([{ action: 'a', label: '编辑' }]))
    })
})

describe('buildInitialQuery', () => {
    it('普通字段给空串，daterange 展开成起止两个键', () => {
        expect(
            buildInitialQuery([
                { prop: 'keyword', label: '关键词' },
                { prop: 'create_time', label: '时间', type: 'daterange' },
                { prop: 'status', label: '状态', type: 'select', defaultValue: 1 }
            ])
        ).toEqual({
            keyword: '',
            create_time_start: '',
            create_time_end: '',
            status: 1
        })
    })

    it('外部初始值覆盖默认值', () => {
        expect(buildInitialQuery([{ prop: 'status', label: '状态' }], { status: undefined })).toEqual({
            status: undefined
        })
    })
})

describe('runAction', () => {
    it('direct 模式直接执行', async () => {
        const executor = vi.fn().mockReturnValue('done')
        const result = await runAction({ action: 'a', label: 'A' }, executor, vi.fn())
        expect(executor).toHaveBeenCalledTimes(1)
        expect(result).toBe('done')
    })

    it('confirm 模式确认后执行，取消返回 null', async () => {
        const executor = vi.fn().mockReturnValue('done')
        const confirmOk = vi.fn().mockResolvedValue(true)
        await runAction({ action: 'a', label: '删除', mode: 'confirm' }, executor, confirmOk)
        expect(confirmOk).toHaveBeenCalledWith('确定要删除吗？', '提示')
        expect(executor).toHaveBeenCalledTimes(1)

        executor.mockClear()
        const confirmCancel = vi.fn().mockRejectedValue(new Error('cancel'))
        const result = await runAction(
            { action: 'a', label: 'A', mode: 'confirm', confirm: '确认删除？' },
            executor,
            confirmCancel
        )
        expect(confirmCancel).toHaveBeenCalledWith('确认删除？', '提示')
        expect(result).toBeNull()
        expect(executor).not.toHaveBeenCalled()
    })

    it('needsConfirm 只认 confirm 模式', () => {
        expect(needsConfirm('confirm')).toBe(true)
        expect(needsConfirm('direct')).toBe(false)
        expect(needsConfirm(undefined)).toBe(false)
    })
})
