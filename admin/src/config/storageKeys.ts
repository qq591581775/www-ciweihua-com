// localStorage 键：列显隐 / 表格密度
// 每个列表页一组独立键，避免共用同一键导致改一页串扰其它页（历史缺陷：五页共用 admin-admin-*）
export const COLUMN_STORE_KEY = 'admin-admin-columns-v1'
export const SIZE_STORE_KEY = 'admin-admin-table-size'

export const ROLE_COLUMN_STORE_KEY = 'admin-role-columns-v1'
export const ROLE_SIZE_STORE_KEY = 'admin-role-table-size'

export const LOG_COLUMN_STORE_KEY = 'admin-log-columns-v1'
export const LOG_SIZE_STORE_KEY = 'admin-log-table-size'

export const TOKEN_COLUMN_STORE_KEY = 'admin-token-columns-v1'
export const TOKEN_SIZE_STORE_KEY = 'admin-token-table-size'

export const MENU_COLUMN_STORE_KEY = 'admin-menu-columns-v1'
export const MENU_SIZE_STORE_KEY = 'admin-menu-table-size'

// Cookie 键：主题设置里控制全局默认显隐的开关，走 cookie 持久化（不随本地缓存清空）
export const DEFAULT_SHOW_SEARCH_COOKIE = 'admin_default_show_search'
