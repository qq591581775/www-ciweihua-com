export type MarketSeed = {
  symbol: string
  name: string
  slug: string
  unit: string
  icon: string
  base: number
  family: string
  intro: string
}

/**
 * 品种骨架
 *
 * 只在静态构建与首屏占位时使用：真实报价、涨跌与成交额由 /api/exchange.market/lists 覆盖。
 * 保留这份数据可以让预渲染出来的每个品种页都有可索引的文案。
 */
export const markets: MarketSeed[] = [
  {
    symbol: 'ROSE',
    name: '玫瑰',
    slug: 'rose',
    unit: '支',
    icon: '/images/flowers/rose.jpg',
    base: 12,
    family: '蔷薇科',
    intro: '切花市场成交量最大的品种，红色卡罗拉、粉色戴安娜是常见规格，节前波动最大。',
  },
  {
    symbol: 'EUSO',
    name: '洋桔梗',
    slug: 'eustoma',
    unit: '支',
    icon: '/images/flowers/eustoma.jpg',
    base: 15,
    family: '龙胆科',
    intro: '花瓣层叠、瓶插期长，是玫瑰之外最稳的配花主力，淡紫与白色走量最好。',
  },
  {
    symbol: 'TULP',
    name: '郁金香',
    slug: 'tulip',
    unit: '支',
    icon: '/images/flowers/tulip.jpg',
    base: 11,
    family: '百合科',
    intro: '季节性最强的品种，冬春集中上市，进口球根与国产球根价差明显。',
  },
  {
    symbol: 'SUNF',
    name: '向日葵',
    slug: 'sunflower',
    unit: '支',
    icon: '/images/flowers/sunflower.jpg',
    base: 9,
    family: '菊科',
    intro: '单支体量大、单价低，毕业季与开业场景集中采购，价格弹性小。',
  },
  {
    symbol: 'HYDR',
    name: '绣球',
    slug: 'hydrangea',
    unit: '支',
    icon: '/images/flowers/hydrangea.jpg',
    base: 18,
    family: '虎耳草科',
    intro: '花头大、易脱水，运输损耗高，蓝紫与浅粉两个色系价格常年分化。',
  },
  {
    symbol: 'LILY',
    name: '百合',
    slug: 'lily',
    unit: '支',
    icon: '/images/flowers/lily.jpg',
    base: 14,
    family: '百合科',
    intro: '多头规格按花头数计价，西伯利亚与索邦是最常见的白色系品种。',
  },
  {
    symbol: 'CARN',
    name: '康乃馨',
    slug: 'carnation',
    unit: '支',
    icon: '/images/flowers/carnation.jpg',
    base: 5,
    family: '石竹科',
    intro: '单价最低、耐运输，母亲节与教师节前需求陡增，日常价格平稳。',
  },
  {
    symbol: 'PEON',
    name: '芍药',
    slug: 'peony',
    unit: '支',
    icon: '/images/flowers/peony.jpg',
    base: 26,
    family: '芍药科',
    intro: '花期集中在四到六月，错过就要等一年，是单价与波动都最高的品种之一。',
  },
  {
    symbol: 'RANU',
    name: '洋牡丹',
    slug: 'ranunculus',
    unit: '支',
    icon: '/images/flowers/ranunculus.jpg',
    base: 12,
    family: '毛茛科',
    intro: '花型饱满、颜色饱和，冬春供应为主，高温季节品质下滑明显。',
  },
  {
    symbol: 'BBRE',
    name: '满天星',
    slug: 'baby-breath',
    unit: '扎',
    icon: '/images/flowers/baby-breath.jpg',
    base: 1.6,
    family: '石竹科',
    intro: '按扎计价的配花，单扎重量轻、用量大，是花束里最常见的填充材料。',
  },
  {
    symbol: 'DAIS',
    name: '小雏菊',
    slug: 'daisy',
    unit: '支',
    icon: '/images/flowers/daisy.jpg',
    base: 3.2,
    family: '菊科',
    intro: '单价低、颜色多，适合做小束与桌面花，全年供应稳定。',
  },
  {
    symbol: 'EUCA',
    name: '尤加利叶',
    slug: 'eucalyptus',
    unit: '扎',
    icon: '/images/flowers/eucalyptus.jpg',
    base: 2.4,
    family: '桃金娘科',
    intro: '叶材里的基础款，银绿色圆叶适配大多数花束，干放后仍可继续使用。',
  },
]

export const findMarketBySlug = (slug: string): MarketSeed | undefined =>
  markets.find((item) => item.slug === slug)

export const findMarketBySymbol = (symbol: string): MarketSeed | undefined =>
  markets.find((item) => item.symbol === symbol.toUpperCase())
