import { describe, expect, it } from 'vitest'
import { findMarketBySlug, findMarketBySymbol, markets } from '~/data/markets'
import { site } from '~/data/site'

describe('品种数据', () => {
  it('覆盖十二个品种且代码、slug 唯一', () => {
    expect(markets).toHaveLength(12)
    expect(new Set(markets.map((item) => item.symbol)).size).toBe(12)
    expect(new Set(markets.map((item) => item.slug)).size).toBe(12)
  })

  it('每个品种都有基准价、单位与配图', () => {
    for (const item of markets) {
      expect(item.base).toBeGreaterThan(0)
      expect(item.unit.length).toBeGreaterThan(0)
      expect(item.icon).toBe(`/images/flowers/${item.slug}.jpg`)
      expect(item.intro.length).toBeGreaterThan(20)
    }
  })

  it('能按代码与 slug 反查', () => {
    expect(findMarketBySymbol('rose')?.name).toBe('玫瑰')
    expect(findMarketBySlug('baby-breath')?.symbol).toBe('BBRE')
    expect(findMarketBySlug('not-exist')).toBeUndefined()
  })
})

describe('站点信息', () => {
  it('域名与体验金符合预期', () => {
    expect(site.domain).toBe('www.ciweihua.com')
    expect(site.url).toBe('https://www.ciweihua.com')
    expect(site.initialBalance).toBe(100000)
  })
})
