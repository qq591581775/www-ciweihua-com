import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'

import SchemaPage from '@/components/schema-page/index.vue'
import SchemaTable from '@/components/schema-table/index.vue'
import type { SchemaAction, SchemaColumn, SchemaSearchField } from '@/utils/schema'

const columns: SchemaColumn[] = [
    { prop: 'id', label: 'ID', width: 90 },
    { prop: 'name', label: '名称' },
    { prop: 'total', label: '数量', type: 'number' }
]
const searchFields: SchemaSearchField[] = [
    { prop: 'keyword', label: '关键词', type: 'input' },
    {
        prop: 'status',
        label: '状态',
        type: 'select',
        options: [
            { label: '启用', value: 1 },
            { label: '禁用', value: 0 }
        ]
    }
]

const factory = async (props: Record<string, any> = {}) => {
    const fetch = vi.fn().mockResolvedValue({
        lists: [{ id: 1, name: '队列A', total: 1234 }],
        count: 1
    })
    const wrapper = mount(SchemaPage, {
        props: { columns, searchFields, fetch, ...props },
        global: { stubs: { Icon: true } }
    })
    await flushPromises()
    return { wrapper, fetch }
}

const findButton = (wrapper: ReturnType<typeof mount>, text: string) =>
    wrapper.findAll('.el-button').find((button) => button.text().includes(text))

describe('schema-page', () => {
    it('按 schema 渲染搜索项与表格数据，并发出 loaded', async () => {
        const { wrapper, fetch } = await factory()
        expect(fetch).toHaveBeenCalledTimes(1)
        expect(fetch.mock.calls[0][0]).toMatchObject({ page_no: 1, page_size: 15 })
        expect(wrapper.emitted('loaded')?.[0]).toEqual([[{ id: 1, name: '队列A', total: 1234 }]])
        expect(wrapper.text()).toContain('关键词')
        expect(wrapper.text()).toContain('队列A')
        expect(wrapper.text()).toContain('1,234')
    })

    it('查询与重置都会重新请求', async () => {
        const { wrapper, fetch } = await factory()
        await findButton(wrapper, '查询')?.trigger('click')
        await flushPromises()
        expect(fetch).toHaveBeenCalledTimes(2)

        await findButton(wrapper, '重置')?.trigger('click')
        await flushPromises()
        expect(fetch).toHaveBeenCalledTimes(3)
    })

    it('顶部动作经 emit action 交给父页面', async () => {
        const topActions: SchemaAction[] = [{ action: 'refresh', label: '刷新' }]
        const { wrapper } = await factory({ topActions })
        await findButton(wrapper, '刷新')?.trigger('click')
        expect(wrapper.emitted('action')?.[0]).toEqual([
            { action: topActions[0], rows: [] }
        ])
    })

    it('行操作按 visible 条件过滤并 emit row-action', async () => {
        const rowActions: SchemaAction[] = [
            { action: 'edit', label: '编辑' },
            { action: 'retry', label: '重试', visible: [{ field: 'name', value: '不存在' }] }
        ]
        const { wrapper } = await factory({ rowActions })
        expect(wrapper.text()).toContain('编辑')
        expect(wrapper.text()).not.toContain('重试')

        // jsdom 下 el-table 插槽的 row 代理对象不易断言，直接从子组件触发事件验证转发
        wrapper.findComponent(SchemaTable).vm.$emit('row-action', {
            action: rowActions[0],
            row: { id: 1 }
        })
        expect(wrapper.emitted('row-action')?.[0]?.[0]).toMatchObject({
            action: { action: 'edit' },
            row: { id: 1 }
        })
    })

    it('请求失败时 emit error 且清空列表', async () => {
        const fetch = vi.fn().mockRejectedValue(new Error('network'))
        const wrapper = mount(SchemaPage, {
            props: { columns, fetch },
            global: { stubs: { Icon: true } }
        })
        await flushPromises()
        expect(wrapper.emitted('error')).toHaveLength(1)
        expect(wrapper.emitted('loaded')).toBeUndefined()
    })
})
