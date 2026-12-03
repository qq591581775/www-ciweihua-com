/**
 * 统计卡片展示规则（借鉴 CRMEB `cards` 的 5 色循环与响应式栅格，去掉其 iconfont 依赖）
 * 纯函数集中在这里，便于单测与多处复用。
 */
export type StatTone = 'primary' | 'success' | 'warning' | 'danger' | 'info'

export const STAT_TONES: StatTone[] = ['primary', 'success', 'warning', 'danger', 'info']

/** 按序号循环配色，负数也能安全取模 */
export const statTone = (index: number): StatTone =>
    STAT_TONES[((index % STAT_TONES.length) + STAT_TONES.length) % STAT_TONES.length]

/** 卡片数量决定每行最少列宽，避免 CRMEB 里那段重复 if / 无 break switch */
export const statGridStyle = (count: number, minWidth = 180): Record<string, string> => ({
    gridTemplateColumns: `repeat(auto-fit, minmax(${minWidth}px, 1fr))`
})

/** 空值统一显示为 -，0 是有效数值不能吞掉 */
export const displayStatValue = (value: string | number | null | undefined): string =>
    value === null || value === undefined || value === '' ? '-' : String(value)
