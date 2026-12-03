import { beforeEach, describe, expect, it, vi } from 'vitest'

const { use } = vi.hoisted(() => ({ use: vi.fn() }))

vi.mock('echarts/core', () => ({ use }))
vi.mock('echarts/charts', () => ({
    BarChart: 'BarChart',
    LineChart: 'LineChart',
    MapChart: 'MapChart',
    PictorialBarChart: 'PictorialBarChart',
    PieChart: 'PieChart',
    RadarChart: 'RadarChart',
    ScatterChart: 'ScatterChart'
}))
vi.mock('echarts/components', () => ({
    AriaComponent: 'AriaComponent',
    CalendarComponent: 'CalendarComponent',
    DataZoomComponent: 'DataZoomComponent',
    GraphicComponent: 'GraphicComponent',
    GridComponent: 'GridComponent',
    LegendComponent: 'LegendComponent',
    ParallelComponent: 'ParallelComponent',
    PolarComponent: 'PolarComponent',
    RadarComponent: 'RadarComponent',
    TimelineComponent: 'TimelineComponent',
    TitleComponent: 'TitleComponent',
    ToolboxComponent: 'ToolboxComponent',
    TooltipComponent: 'TooltipComponent',
    VisualMapComponent: 'VisualMapComponent'
}))
vi.mock('echarts/features', () => ({
    LabelLayout: 'LabelLayout',
    UniversalTransition: 'UniversalTransition'
}))
vi.mock('echarts/renderers', () => ({ CanvasRenderer: 'CanvasRenderer' }))

import { setupEcharts } from '@/utils/echarts'

describe('echarts 按需注册', () => {
    beforeEach(() => use.mockClear())

    it('调用 echarts.use 且注册全部 24 个模块', () => {
        setupEcharts()

        expect(use).toHaveBeenCalledTimes(1)
        const registered = use.mock.calls[0][0] as string[]
        expect(registered).toHaveLength(24)
        expect(registered.every(Boolean)).toBe(true)
    })

    it('图表、坐标系组件、特性与渲染器都在注册列表中', () => {
        setupEcharts()
        const registered = use.mock.calls[0][0] as string[]

        expect(registered).toContain('PieChart')
        expect(registered).toContain('LineChart')
        expect(registered).toContain('GridComponent')
        expect(registered).toContain('TooltipComponent')
        expect(registered).toContain('LabelLayout')
        expect(registered).toContain('CanvasRenderer')
    })
})
