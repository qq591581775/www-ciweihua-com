import { describe, expect, it, vi } from 'vitest'

import { MenuEnum } from '@/enums/appEnums'
import { createRouteRecord, filterAsyncRoutes, loadRouteView, type AdminMenuRoute } from '@/router/menu'

// 菜单表新语义：url 是页面路径（与 views 目录一致），perms 是接口权限。
// 这里用后端真实返回形状的样本，锁定「菜单 → 路由」的推导结果。
const menu = (patch: Partial<AdminMenuRoute>): AdminMenuRoute => ({
    id: 1,
    pid: 0,
    name: '',
    url: '',
    perms: '',
    icon: '',
    type: MenuEnum.MENU,
    sort: 0,
    is_show: 1,
    ...patch
})

const routes: AdminMenuRoute[] = [
    menu({ id: 1, name: '主页', url: 'index', perms: 'index/index' }),
    menu({
        id: 2,
        name: '管理',
        type: MenuEnum.CATALOGUE,
        url: 'admin',
        children: [
            menu({ id: 3, pid: 2, name: '管理员列表', url: 'admin/admin/index', perms: 'admin.admin/index' }),
            menu({ id: 8, pid: 2, name: '角色管理', url: 'admin/admin/role', perms: 'admin.role/lists' }),
            menu({ id: 9, pid: 2, name: '新增管理员', type: MenuEnum.BUTTON, perms: 'admin.admin/add' })
        ]
    }),
    menu({
        id: 24,
        name: '内容',
        type: MenuEnum.CATALOGUE,
        url: 'cms',
        children: [
            menu({ id: 51, pid: 24, name: '文章管理', url: 'cms/article', perms: 'cms.article/lists' }),
            menu({ id: 57, pid: 24, name: '栏目管理', url: 'cms/category', perms: 'cms.category/lists' }),
            menu({ id: 999, pid: 24, name: '已下线的页面', url: 'cms/removed', perms: 'cms.removed/lists' })
        ]
    }),
    menu({ id: 151, name: '移动端', type: MenuEnum.CATALOGUE, url: 'mobile' })
]

describe('菜单转路由', () => {
    const records = filterAsyncRoutes(routes)
    const byPath = (path: string) => records.find((item) => item.path === path)

    it('页面路径直接来自菜单 url，一级页面加前导斜杠', () => {
        expect(byPath('/index')).toBeTruthy()
        expect(byPath('/index')?.meta?.perms).toBe('index/index')
    })

    it('目录用单段路由，页面去掉终端前缀后仍是绝对路径', () => {
        const catalog = byPath('/admin')
        expect(catalog?.path).toBe('/admin')
        // history 的 base 已是 /admin/，页面 path 不再重复终端段
        const children = (catalog?.children ?? []).map((item) => item.path)
        expect(children).toEqual(['/admin/index', '/admin/role'])
    })

    it('浏览器地址 = base + 路由路径，与菜单 url 一致', () => {
        const detail = createRouteRecord(menu({ id: 3, name: '管理员列表', url: 'admin/admin/index' }), false)
        // /admin/ + /admin/index = /admin/admin/index
        expect('/admin' + detail?.path).toBe('/admin/admin/index')
    })

    it('按钮（type=A）不进路由', () => {
        const catalog = byPath('/admin')
        const names = (catalog?.children ?? []).map((item) => String(item.meta?.title))
        expect(names).not.toContain('新增管理员')
    })

    it('页面路径没有对应视图时整条丢弃，不抛错', () => {
        const catalog = byPath('/cms')
        const paths = (catalog?.children ?? []).map((item) => item.path)
        expect(paths).toEqual(['/cms/article', '/cms/category'])
        vi.restoreAllMocks()
    })

    it('无子项的目录挂自身页面并重定向过去', () => {
        const catalog = byPath('/mobile')
        expect(catalog?.redirect).toBe('/mobile/index')
        expect((catalog?.children ?? []).length).toBe(1)
        expect(catalog?.children?.[0]?.meta?.title).toBe('移动端')
    })

    it('视图支持「同名文件」与「同名目录下的 index.vue」两种布局', () => {
        // 单文件页面：views/admin/admin/role.vue
        expect(loadRouteView('admin/admin/role')).toBeTruthy()
        // 目录页面：views/cms/article/index.vue
        expect(loadRouteView('cms/article/index')).toBeTruthy()
        // 两条路径都能被菜单 url 解析出来（resolveRouteView 内部按两级候选尝试）
        expect(createRouteRecord(menu({ id: 51, name: '文章管理', url: 'cms/article' }), false)).toBeTruthy()
        expect(loadRouteView('cms/not-exist')).toBeNull()
    })

    it('单条页面记录也能独立生成', () => {
        const record = createRouteRecord(menu({ id: 3, name: '管理员列表', url: 'admin/admin/index' }), false)
        expect(record?.path).toBe('/admin/index')
        expect(record?.meta?.title).toBe('管理员列表')
    })
})
