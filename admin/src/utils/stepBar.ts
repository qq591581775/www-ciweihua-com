/**
 * 步骤条纯逻辑（借鉴 CRMEB `steps` 的形态，重写其有缺陷的 lineWidth switch）
 * CRMEB 原实现 switch 缺 break，任何步数都落到 wd100；这里连接线宽度交给 flex 自适应。
 */
export interface StepItem {
    title: string
    description?: string
}

export type StepState = 'done' | 'current' | 'todo'

export const normalizeSteps = (steps: (string | StepItem)[]): StepItem[] =>
    steps.map((step) => (typeof step === 'string' ? { title: step } : step))

export const stepState = (index: number, active: number): StepState => {
    if (index < active) return 'done'
    if (index === active) return 'current'
    return 'todo'
}
