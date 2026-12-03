import dayjs from 'dayjs'

/**
 * 系统日期范围快捷项（唯一真源）
 *
 * 借鉴 CRMEB `libs/timeOptions` 的「快捷项集中声明」思路，但按本项目的数据契约实现：
 * - value 返回原生 Date 数组，可直接交给 Element Plus 的 `el-date-picker :shortcuts`
 * - 同时提供字符串区间解析，供 `date-radio` 直接写入列表页的时间查询参数
 * - 时间格式与 `daterange-picker` 的 value-format 保持一致（秒级精度）
 */
export interface DateShortcut {
    text: string
    value: () => [Date, Date]
}

export const DEFAULT_DATE_FORMAT = 'YYYY-MM-DD HH:mm:ss'

const todayStart = () => dayjs().startOf('day').toDate()
const todayEnd = () => dayjs().endOf('day').toDate()

export const DATE_SHORTCUTS: DateShortcut[] = [
    { text: '今天', value: () => [todayStart(), todayEnd()] },
    {
        text: '昨天',
        value: () => [
            dayjs().subtract(1, 'day').startOf('day').toDate(),
            dayjs().subtract(1, 'day').endOf('day').toDate()
        ]
    },
    {
        text: '近 7 天',
        value: () => [dayjs().subtract(6, 'day').startOf('day').toDate(), todayEnd()]
    },
    {
        text: '近 30 天',
        value: () => [dayjs().subtract(29, 'day').startOf('day').toDate(), todayEnd()]
    },
    { text: '本月', value: () => [dayjs().startOf('month').toDate(), todayEnd()] },
    {
        text: '近 90 天',
        value: () => [dayjs().subtract(89, 'day').startOf('day').toDate(), todayEnd()]
    },
    { text: '本周', value: () => [dayjs().startOf('week').toDate(), todayEnd()] },
    {
        text: '上月',
        value: () => [
            dayjs().subtract(1, 'month').startOf('month').toDate(),
            dayjs().subtract(1, 'month').endOf('month').toDate()
        ]
    },
    { text: '今年', value: () => [dayjs().startOf('year').toDate(), todayEnd()] },
    {
        text: '近半年',
        value: () => [dayjs().subtract(6, 'month').startOf('day').toDate(), todayEnd()]
    },
    {
        text: '近一年',
        value: () => [dayjs().subtract(1, 'year').startOf('day').toDate(), todayEnd()]
    }
]

/** 把 Date 区间格式化为后端查询参数使用的字符串区间 */
export const formatDateRange = (
    range: [Date, Date],
    format = DEFAULT_DATE_FORMAT
): [string, string] => [dayjs(range[0]).format(format), dayjs(range[1]).format(format)]

/**
 * 取第 index 个快捷项的字符串区间；越界返回 null。
 * date-radio 与「按快捷项回填查询条件」的逻辑共用此入口，避免两处各算一遍时间。
 */
export const resolveShortcut = (
    index: number,
    format = DEFAULT_DATE_FORMAT,
    shortcuts: DateShortcut[] = DATE_SHORTCUTS
): [string, string] | null => {
    const item = shortcuts[index]
    if (!item) return null
    return formatDateRange(item.value(), format)
}
