import { ElMessageBox } from 'element-plus'

import type { SchemaAction } from './schema'

/** CRMEB `useSchemaAction` 的确认交互，改为可注入确认函数以便单测 */
export type ConfirmFn = (message: string, title: string) => Promise<unknown>

export const needsConfirm = (mode?: SchemaAction['mode']): boolean => mode === 'confirm'

export const defaultConfirm: ConfirmFn = (message, title) =>
    ElMessageBox.confirm(message, title, {
        type: 'warning',
        confirmButtonText: '确定',
        cancelButtonText: '取消'
    })

/**
 * 执行动作：confirm 模式先弹确认框，取消时返回 null；direct 模式直接执行。
 * @param executor 真正执行业务的函数，返回值原样透传
 */
export const runAction = async <T>(
    action: SchemaAction,
    executor: () => T | Promise<T>,
    confirm: ConfirmFn = defaultConfirm
): Promise<T | null> => {
    if (needsConfirm(action.mode)) {
        try {
            await confirm(action.confirm || `确定要${action.label || '执行该操作'}吗？`, '提示')
        } catch {
            return null
        }
    }
    return executor()
}
