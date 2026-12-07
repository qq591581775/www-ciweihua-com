export const fmtPrice = (value: number | null | undefined, digits = 2): string => {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '—'
  return Number(value).toFixed(digits)
}

export const fmtPct = (value: number | null | undefined): string => {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '—'
  const n = Number(value)
  return `${n > 0 ? '+' : ''}${n.toFixed(2)}%`
}

export const fmtSigned = (value: number | null | undefined, digits = 2): string => {
  if (value === null || value === undefined || Number.isNaN(Number(value))) return '—'
  const n = Number(value)
  return `${n > 0 ? '+' : ''}${n.toFixed(digits)}`
}

export const fmtAmount = (value: number | null | undefined): string => {
  const n = Number(value ?? 0)
  if (!Number.isFinite(n)) return '—'
  if (Math.abs(n) >= 100000000) return `${(n / 100000000).toFixed(2)} 亿`
  if (Math.abs(n) >= 10000) return `${(n / 10000).toFixed(2)} 万`
  return n.toFixed(2)
}

export const fmtInt = (value: number | null | undefined): string => {
  const n = Number(value ?? 0)
  return Number.isFinite(n) ? n.toLocaleString('zh-CN') : '—'
}

/** 涨跌方向：红涨绿跌 */
export const trendClass = (value: number | null | undefined): string => {
  const n = Number(value ?? 0)
  if (n > 0) return 'up'
  if (n < 0) return 'down'
  return 'flat'
}

export const fmtClock = (timestamp: number): string => {
  const date = new Date(timestamp * 1000)
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${pad(date.getHours())}:${pad(date.getMinutes())}`
}

export const fmtDate = (timestamp: number): string => {
  const date = new Date(timestamp * 1000)
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

export const PERIOD_LABELS: Record<string, string> = {
  '1m': '分时',
  '5m': '5 分',
  '15m': '15 分',
  '1h': '1 小时',
  '1d': '日线',
}
