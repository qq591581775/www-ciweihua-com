import { beforeEach, describe, expect, it, vi } from 'vitest'

const { state } = vi.hoisted(() => ({ state: { perms: [] as string[] } }))

vi.mock('@/stores/modules/user', () => ({ default: () => state }))

import permsDirective from '@/directives/perms'

function mount(value: unknown) {
    const parent = document.createElement('div')
    parent.appendChild(document.createElement('button'))
    permsDirective.mounted(
        parent.firstElementChild as HTMLElement,
        {
            value
        } as unknown as { value: string[] }
    )
    return parent
}

describe('v-perms 权限指令', () => {
    beforeEach(() => {
        state.perms = []
    })

    it('拥有权限时保留元素', () => {
        state.perms = ['menu/edit']
        expect(mount(['menu/edit']).children).toHaveLength(1)
    })

    it('没有权限时移除元素', () => {
        state.perms = ['menu/add']
        expect(mount(['menu/edit']).children).toHaveLength(0)
    })

    it('通配符 * 放行所有权限', () => {
        state.perms = ['*']
        expect(mount(['anything']).children).toHaveLength(1)
    })

    it('空数组跳过校验，保留元素', () => {
        expect(mount([]).children).toHaveLength(1)
    })

    it('非数组值抛出用法错误', () => {
        expect(() => mount('menu/edit')).toThrow('like v-perms')
    })
})
