import type { Ref } from 'vue'
import { computed } from 'vue'

/** 插件安装/升级/卸载/启停共用「前置检查 → 确认执行 → 完成」三步进度 */
export const ADDON_STEPS = ['前置检查', '确认执行', '完成']

/**
 * @param loading 前置检查请求中（第 0 步进行中）
 * @param finished 动作已执行完成（第 2 步）
 * @returns 当前步骤序号，其余情况为第 1 步（等待确认执行）
 */
export const useAddonSteps = (loading: Ref<boolean>, finished: Ref<boolean>) =>
    computed(() => (loading.value ? 0 : finished.value ? 2 : 1))
