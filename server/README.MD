# Movesay 管理系统

Movesay 是一套公司官网系统：管理后台（平台自身）、后端 API、官网静态站（Nuxt），以及 **一套 UniApp 前端** 覆盖 H5 / 小程序 / APP。

## 模块功能

- 管理员模块 admin 所有管理员相关
- 内容模块 cms 所有文章内容相关
- 系统模块 sys 所有系统相关
- 主题模块 theme 所有页面装修布局相关
- 用户模块 user 所有用户相关

## 模块归属

- 商户 / 门店 / 收银 / 供应商 / 代理商 / 车库（dch）/ 商品（shop）/ 订单（order）/ 财务（finan）/ 营销（promo）/ 通知站内信（notice）/ 支付（payment）等模块与插件（addons）能力均已下线，代码、菜单与数据表一并移除
- 微信 / 第三方登录、扫码登录与三方账号绑定已下线（微信侧仅有入口没有后端能力），登录方式只剩账号密码与短信验证码

## 技术栈

| 子项目 | 位置 | 框架 | 核心依赖 |
| ------ | ---- | ---- | -------- |
| 后端 API | 仓库根（`app/`、`public/`、`route/`） | ThinkPHP 8 | 七牛云/阿里云 OSS、腾讯云 SMS |
| 管理后台 | `view/admin` | Vue 3 + Vite | Element Plus、Pinia、Vue Router |
| 用户端 | `view/uniapp` | uni-app 3.0 | vk-uview-ui、z-paging、Vite |
| 官网静态站 | `view/web` | Nuxt | 产物输出到 `public/web` |

> 目录约定：**仓库根就是 ThinkPHP 应用根**，各端前端统一放 `view/<终端名>/`，构建产物落 `public/<终端名>/`。新增终端在 `view/` 下建工程即可（终端枚举 `app/common/enum/TerminalEnum.php` 现只有 admin / pc / web / uniapp）。

## 环境要求

- PHP 8.4 / Composer
- Node.js 20+ / npm 9+
- MySQL 8.4
- Redis

## 开发文档

