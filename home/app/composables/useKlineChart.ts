import type { Ref } from 'vue'
import type { Kline } from '~/composables/useExchangeApi'

const UP = '#d8433c'
const DOWN = '#129b6c'
const GRID = '#e8ece6'
const TEXT = '#8a948c'
const CROSS = '#c8d0c6'

/**
 * 极简 K 线图：主图蜡烛 + 成交量副图，用 Canvas 绘制，不引第三方图表库。
 */
export const useKlineChart = (canvasRef: Ref<HTMLCanvasElement | null>, points: Ref<Kline[]>) => {
  let frame = 0

  const draw = () => {
    const canvas = canvasRef.value
    if (!canvas) return

    const parent = canvas.parentElement
    if (!parent) return

    const width = parent.clientWidth
    const height = parent.clientHeight
    if (width < 40 || height < 40) return

    const dpr = window.devicePixelRatio || 1
    canvas.width = Math.floor(width * dpr)
    canvas.height = Math.floor(height * dpr)
    canvas.style.width = `${width}px`
    canvas.style.height = `${height}px`

    const ctx = canvas.getContext('2d')
    if (!ctx) return
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0)
    ctx.clearRect(0, 0, width, height)

    const padTop = 12
    const padRight = 58
    const padBottom = 22
    const plotWidth = width - padRight - 8
    const priceHeight = (height - padTop - padBottom) * 0.76
    const volumeTop = padTop + priceHeight + 14
    const volumeHeight = height - padBottom - volumeTop

    const data = points.value ?? []
    if (!data.length) {
      ctx.fillStyle = TEXT
      ctx.font = '13px -apple-system, "PingFang SC", sans-serif'
      ctx.fillText('行情加载中…', 16, height / 2)
      return
    }

    let max = -Infinity
    let min = Infinity
    let maxVol = 0
    for (const bar of data) {
      max = Math.max(max, bar.high)
      min = Math.min(min, bar.low)
      maxVol = Math.max(maxVol, bar.volume)
    }
    if (max === min) {
      max += max * 0.01
      min -= min * 0.01
    }
    const padding = (max - min) * 0.08
    max += padding
    min -= padding

    const yOf = (price: number) => padTop + ((max - price) / (max - min)) * priceHeight

    // 网格与价格刻度
    ctx.font = '11px ui-monospace, SFMono-Regular, Menlo, monospace'
    ctx.textAlign = 'left'
    ctx.textBaseline = 'middle'
    for (let i = 0; i <= 4; i++) {
      const price = min + ((max - min) * i) / 4
      const y = yOf(price)
      ctx.strokeStyle = GRID
      ctx.lineWidth = 1
      ctx.beginPath()
      ctx.moveTo(8, y)
      ctx.lineTo(plotWidth + 8, y)
      ctx.stroke()

      ctx.fillStyle = TEXT
      ctx.fillText(price.toFixed(2), plotWidth + 14, y)
    }

    const slot = plotWidth / data.length
    const bodyWidth = Math.max(1, Math.min(12, slot * 0.62))

    data.forEach((bar, index) => {
      const cx = 8 + slot * index + slot / 2
      const rising = bar.close >= bar.open
      const color = rising ? UP : DOWN

      ctx.strokeStyle = color
      ctx.fillStyle = color
      ctx.lineWidth = 1

      ctx.beginPath()
      ctx.moveTo(cx, yOf(bar.high))
      ctx.lineTo(cx, yOf(bar.low))
      ctx.stroke()

      const openY = yOf(bar.open)
      const closeY = yOf(bar.close)
      const top = Math.min(openY, closeY)
      const bodyHeight = Math.max(1, Math.abs(closeY - openY))

      if (rising) {
        ctx.fillStyle = '#ffffff'
        ctx.fillRect(cx - bodyWidth / 2, top, bodyWidth, bodyHeight)
        ctx.strokeRect(cx - bodyWidth / 2, top, bodyWidth, bodyHeight)
      } else {
        ctx.fillRect(cx - bodyWidth / 2, top, bodyWidth, bodyHeight)
      }

      if (maxVol > 0) {
        const volHeight = (bar.volume / maxVol) * volumeHeight
        ctx.fillStyle = rising ? 'rgba(216,67,60,0.18)' : 'rgba(18,155,108,0.18)'
        ctx.fillRect(cx - bodyWidth / 2, volumeTop + volumeHeight - volHeight, bodyWidth, volHeight)
      }
    })

    // 最新价虚线
    const lastBar = data[data.length - 1]
    if (lastBar) {
      const y = yOf(lastBar.close)
      ctx.setLineDash([4, 4])
      ctx.strokeStyle = CROSS
      ctx.beginPath()
      ctx.moveTo(8, y)
      ctx.lineTo(plotWidth + 8, y)
      ctx.stroke()
      ctx.setLineDash([])

      const label = lastBar.close.toFixed(2)
      ctx.fillStyle = lastBar.close >= lastBar.open ? UP : DOWN
      const labelWidth = ctx.measureText(label).width + 10
      ctx.fillRect(plotWidth + 8, y - 8, labelWidth, 16)
      ctx.fillStyle = '#ffffff'
      ctx.fillText(label, plotWidth + 13, y)
    }

    // 时间刻度
    ctx.fillStyle = TEXT
    const step = Math.max(1, Math.floor(data.length / 5))
    data.forEach((bar, index) => {
      if (index % step !== 0) return
      const date = new Date(bar.time * 1000)
      const label = `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`
      const x = 8 + slot * index + slot / 2
      ctx.textAlign = index === 0 ? 'left' : 'center'
      ctx.fillText(label, index === 0 ? 8 : x, height - 10)
    })
    ctx.textAlign = 'left'
  }

  const render = () => {
    if (frame) cancelAnimationFrame(frame)
    frame = requestAnimationFrame(draw)
  }

  onMounted(() => {
    render()
    const canvas = canvasRef.value
    if (canvas?.parentElement && typeof ResizeObserver !== 'undefined') {
      const observer = new ResizeObserver(() => render())
      observer.observe(canvas.parentElement)
      onBeforeUnmount(() => observer.disconnect())
    }
  })

  watch(points, () => render(), { deep: true })

  return { render }
}
