export type Quote = {
  symbol: string
  name: string
  slug: string
  unit: string
  icon: string
  last: number
  prevClose: number
  high: number
  low: number
  change: number
  changePct: number
  volume: number
  turnover: number
  tickSize: number
  minQty: number
  maxQty: number
  feeRate: number
}

export type DepthLevel = { price: number; qty: number }
export type Depth = { asks: DepthLevel[]; bids: DepthLevel[]; last: number }
export type Trade = { id: number; price: number; qty: number; side: string; time: string }
export type Kline = {
  time: number
  open: number
  high: number
  low: number
  close: number
  volume: number
}
export type Position = {
  symbol: string
  name: string
  unit: string
  qty: number
  avgPrice: number
  last: number
  marketValue: number
  cost: number
  floatingPnl: number
  floatingPct: number
  realizedPnl: number
  changePct: number
}
export type OrderItem = {
  id: number
  orderNo: string
  symbol: string
  side: 'buy' | 'sell'
  type: 'limit' | 'market'
  price: number
  qty: number
  filledQty: number
  avgPrice: number
  fee: number
  status: string
  time: string
}
export type AssetSummary = {
  balance: number
  available: number
  frozen: number
  marketValue: number
  totalAssets: number
  floatingPnl: number
  realizedPnl: number
  initial: number
}
export type FundLog = {
  id: number
  type: string
  symbol: string
  amount: number
  balance: number
  qty: number
  price: number
  remark: string
  time: string
}

type ApiResponse<T> = { code: number; msg: string; data: T }

export const useExchangeApi = () => {
  const config = useRuntimeConfig()
  const base = (config.public.apiBase as string) || '/api'
  const auth = useAuth()

  const request = async <T>(path: string, options: Record<string, unknown> = {}): Promise<T> => {
    const headers: Record<string, string> = {}
    if (auth.token.value) headers.token = auth.token.value

    const response = await $fetch<ApiResponse<T>>(`${base}${path}`, {
      ...options,
      headers: { ...headers, ...((options.headers as Record<string, string>) ?? {}) },
    })

    if (response.code !== 0) {
      throw new Error(response.msg || '请求失败')
    }

    return response.data
  }

  return {
    base,
    quotes: () =>
      request<{
        list: Quote[]
        stat: { count: number; turnover: number; up: number; down: number; flat: number }
      }>('/exchange.market/lists'),
    detail: (symbol: string) =>
      request<{ market: Quote; depth: Depth; trades: Trade[] }>(
        `/exchange.market/detail?symbol=${encodeURIComponent(symbol)}`,
      ),
    klines: (symbol: string, period: string, limit = 120) =>
      request<{ points: Kline[] }>(
        `/exchange.market/klines?symbol=${encodeURIComponent(symbol)}&period=${period}&limit=${limit}`,
      ),
    depth: (symbol: string) =>
      request<Depth>(`/exchange.market/depth?symbol=${encodeURIComponent(symbol)}`),
    trades: (symbol: string, limit = 30) =>
      request<Trade[]>(
        `/exchange.market/trades?symbol=${encodeURIComponent(symbol)}&limit=${limit}`,
      ),
    summary: () => request<AssetSummary>('/exchange.asset/summary'),
    positions: () => request<Position[]>('/exchange.asset/positions'),
    logs: (limit = 30) => request<FundLog[]>(`/exchange.asset/logs?limit=${limit}`),
    orders: (status = 'all') => request<OrderItem[]>(`/exchange.order/lists?status=${status}`),
    place: (payload: Record<string, string | number>) =>
      request<{
        id: number
        orderNo: string
        status: string
        filledQty: number
        avgPrice: number
        fee: number
      }>('/exchange.order/create', { method: 'POST', body: payload }),
    cancel: (id: number) =>
      request<Record<string, never>>('/exchange.order/cancel', { method: 'POST', body: { id } }),
  }
}
