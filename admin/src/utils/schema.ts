/**
 * Schema 驱动列表的类型与纯逻辑
 *
 * 借鉴 CRMEB `SchemaPage` 的列类型分发 / 行操作可见性 / 动作模式，
 * 去掉其后端 schema 网关、form-create、i18n、wangEditor 依赖：
 * 页面直接用 TS 声明 columns / searchFields / actions，数据由 fetch 回调注入。
 */
export type TagTheme = 'primary' | 'success' | 'warning' | 'danger' | 'info'

export type ColumnType =
    | 'text'
    | 'number'
    | 'amount'
    | 'datetime'
    | 'date'
    | 'tag'
    | 'image'
    | 'switch'
    | 'link'
    | 'ellipsis'

export interface SchemaColumn {
    prop: string
    label: string
    type?: ColumnType
    width?: number | string
    minWidth?: number | string
    align?: 'left' | 'center' | 'right'
    fixed?: boolean | string
    sortable?: boolean
    /** tag 类型的值映射：{ '1': { label: '启用', theme: 'success' } } */
    map?: Record<string, { label?: string; theme?: TagTheme }>
    onValue?: string | number
    offValue?: string | number
    formatter?: (value: any, row: Record<string, any>) => string
}

export interface SchemaOption {
    label: string
    value: any
}

export interface SchemaSearchField {
    prop: string
    label: string
    type?: 'input' | 'select' | 'number' | 'date' | 'daterange'
    options?: SchemaOption[]
    placeholder?: string
    /** daterange 类型写入查询对象的两个键 */
    startKey?: string
    endKey?: string
    defaultValue?: any
}

export type ActionMode = 'confirm' | 'direct'

export interface ActionCondition {
    field: string
    value?: any
    op?: 'eq' | 'neq' | 'gt' | 'lt' | 'gte' | 'lte' | 'empty' | 'not_empty'
}

export interface SchemaAction {
    action: string
    label: string
    mode?: ActionMode
    confirm?: string
    theme?: TagTheme
    visible?: ActionCondition[]
}

export const normalizeColumns = (columns: SchemaColumn[]): SchemaColumn[] =>
    columns.map((column) => ({ type: 'text' as ColumnType, ...column }))

/** 单元格文本：空值统一为 -，tag 走 map，日期/金额按本项目数据格式处理（时间本身就是字符串） */
export const formatCellText = (column: SchemaColumn, row: Record<string, any>): string => {
    const value = row?.[column.prop]
    if (column.formatter) return column.formatter(value, row)
    if (column.type === 'tag') {
        const conf = (column.map || {})[String(value ?? '')] || {}
        if (conf.label !== undefined) return conf.label
        return value === null || value === undefined || value === '' ? '-' : String(value)
    }
    if (value === null || value === undefined || value === '') return '-'
    switch (column.type) {
        case 'number': {
            const num = Number(value)
            return Number.isFinite(num) ? num.toLocaleString('zh-CN') : String(value)
        }
        case 'amount': {
            const num = Number(value)
            return Number.isFinite(num) ? `¥${num.toFixed(2)}` : String(value)
        }
        case 'date':
            return String(value).slice(0, 10)
        default:
            return String(value)
    }
}

/** 行操作显示条件：所有条件都满足才显示（未声明条件时始终显示） */
export const isActionVisible = (action: SchemaAction, row: Record<string, any>): boolean =>
    (action.visible || []).every(({ field, value, op = 'eq' }) => {
        const rowValue = row?.[field]
        const isEmpty = rowValue === '' || rowValue === null || rowValue === undefined
        switch (op) {
            case 'eq':
                return String(rowValue) === String(value)
            case 'neq':
                return String(rowValue) !== String(value)
            case 'gt':
                return Number(rowValue) > Number(value)
            case 'lt':
                return Number(rowValue) < Number(value)
            case 'gte':
                return Number(rowValue) >= Number(value)
            case 'lte':
                return Number(rowValue) <= Number(value)
            case 'empty':
                return isEmpty
            case 'not_empty':
                return !isEmpty
            default:
                return true
        }
    })

/** 操作列宽度按按钮文案长度估算，避免手动写死 */
export const actionColumnWidth = (actions: SchemaAction[]): number =>
    Math.max(100, actions.reduce((sum, item) => sum + (item.label || '').length * 13 + 20, 0) + 40)

/** 生成搜索表单初始查询对象；daterange 展开成起止两个键 */
export const buildInitialQuery = (
    fields: SchemaSearchField[],
    initial: Record<string, any> = {}
): Record<string, any> => {
    const query: Record<string, any> = {}
    for (const field of fields) {
        if (field.type === 'daterange') {
            query[field.startKey || `${field.prop}_start`] = ''
            query[field.endKey || `${field.prop}_end`] = ''
        } else {
            query[field.prop] = field.defaultValue ?? ''
        }
    }
    return { ...query, ...initial }
}
