import { describe, expect, it } from 'vitest'
import { fmtAmount, fmtInt, fmtPct, fmtPrice, fmtSigned, trendClass } from '~/utils/format'

describe('行情格式化', () => {
  it('价格保留两位小数，空值显示占位符', () => {
    expect(fmtPrice(11.7)).toBe('11.70')
    expect(fmtPrice(0)).toBe('0.00')
    expect(fmtPrice(null)).toBe('—')
  })

  it('涨跌幅带符号', () => {
    expect(fmtPct(2.345)).toBe('+2.35%')
    expect(fmtPct(-0.8)).toBe('-0.80%')
    expect(fmtPct(0)).toBe('0.00%')
  })

  it('金额按万、亿缩写', () => {
    expect(fmtAmount(12000)).toBe('1.20 万')
    expect(fmtAmount(230000000)).toBe('2.30 亿')
    expect(fmtAmount(320)).toBe('320.00')
  })

  it('盈亏带正负号', () => {
    expect(fmtSigned(12.5)).toBe('+12.50')
    expect(fmtSigned(-3)).toBe('-3.00')
  })

  it('整数千分位', () => {
    expect(fmtInt(12345)).toBe('12,345')
  })

  it('涨跌配色：红涨绿跌', () => {
    expect(trendClass(1)).toBe('up')
    expect(trendClass(-1)).toBe('down')
    expect(trendClass(0)).toBe('flat')
  })
})
