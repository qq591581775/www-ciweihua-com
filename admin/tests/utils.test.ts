import { describe, expect, it } from 'vitest'

import { noticeStoreKey } from '@/config/storageKeys'
import {
    addUnit,
    arrayToTree,
    getNormalPath,
    isEmpty,
    objectToQuery,
    tagType,
    treeToArray
} from '@/utils/util'

describe('utils/util 纯函数', () => {
    it('addUnit 给数字补单位，已有单位或非数字原样返回', () => {
        expect(addUnit(12)).toBe('12px')
        expect(addUnit('12')).toBe('12px')
        expect(addUnit(12, 'em')).toBe('12em')
        expect(addUnit('12px')).toBe('12px')
    })

    it('isEmpty 只把 undefined 视为空', () => {
        expect(isEmpty(undefined)).toBe(true)
        expect(isEmpty(0)).toBe(false)
        expect(isEmpty('')).toBe(false)
    })

    it('treeToArray 广度优先摊平且不修改原数据', () => {
        const tree = [{ id: 1, children: [{ id: 2, children: [{ id: 3 }] }, { id: 4 }] }]
        const flat = treeToArray(tree)

        expect(flat.map((item) => item.id)).toEqual([1, 2, 4, 3])
        expect(flat.every((item) => !('children' in item))).toBe(true)
        expect(tree[0].children).toHaveLength(2)
    })

    it('arrayToTree 按 pid 挂载子节点', () => {
        const result = arrayToTree([
            { id: 1, pid: 0 },
            { id: 2, pid: 1 },
            { id: 3, pid: 1 }
        ])

        expect(result).toHaveLength(1)
        expect(result[0].children.map((item: { id: number }) => item.id)).toEqual([2, 3])
    })

    it('getNormalPath 去掉结尾斜杠并保留空值', () => {
        expect(getNormalPath('/admin/sys/log/')).toBe('/admin/sys/log')
        expect(getNormalPath('')).toBe('')
        expect(getNormalPath('undefined')).toBe('undefined')
    })

    it('objectToQuery 编码普通值与嵌套对象', () => {
        expect(objectToQuery({ a: 1, b: 'x y' })).toBe('a=1&b=x%20y')
        expect(objectToQuery({ filter: { name: 'a', skip: undefined } })).toBe(
            'filter%5Bname%5D=a'
        )
        expect(objectToQuery({})).toBe('')
    })

    it('tagType 把 error 映射为 danger，空值回退 info', () => {
        expect(tagType('error')).toBe('danger')
        expect(tagType('success')).toBe('success')
        expect(tagType('')).toBe('info')
    })
})

describe('config/storageKeys', () => {
    it('noticeStoreKey 按路由路径生成统一键名', () => {
        expect(noticeStoreKey('/admin/sys/log')).toBe('admin-admin-sys-log-notice')
        expect(noticeStoreKey('/admin/sys/log', 'notice-visible')).toBe(
            'admin-admin-sys-log-notice-visible'
        )
        expect(noticeStoreKey('/admin/index')).toBe('admin-admin-index-notice')
    })
})
