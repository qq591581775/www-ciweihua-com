# 管理后台（admin）

基于 Vue 3 + Vite + Element Plus 构建的管理后台。

## 推荐 IDE 配置

[VSCode](https://code.visualstudio.com/) + [Volar](https://marketplace.visualstudio.com/items?itemName=Vue.volar)（并禁用 Vetur）+ [TypeScript Vue Plugin (Volar)](https://marketplace.visualstudio.com/items?itemName=Vue.vscode-typescript-vue-plugin)。

## `.vue` 文件的 TypeScript 类型支持

TypeScript 默认无法处理 `.vue` 导入的类型信息，因此我们使用 `vue-tsc` 替代 `tsc` 进行类型检查。在编辑器中，需要安装 [TypeScript Vue Plugin (Volar)](https://marketplace.visualstudio.com/items?itemName=Vue.vscode-typescript-vue-plugin) 以使 TypeScript 语言服务识别 `.vue` 类型。

如果独立的 TypeScript 插件速度不够快，Volar 还提供了性能更好的 [接管模式](https://github.com/johnsoncodehk/volar/discussions/471#discussioncomment-1361669)，可通过以下步骤启用：

1. 禁用内置的 TypeScript 扩展
    1. 从 VSCode 命令面板运行 `Extensions: Show Built-in Extensions`
    2. 找到 `TypeScript and JavaScript Language Features`，右键选择 `Disable (Workspace)`
2. 从命令面板运行 `Developer: Reload Window` 重载 VSCode 窗口。

## 自定义配置

参见 [Vite 配置参考](https://vitejs.dev/config/)。

## 项目安装

```sh
npm install
```

### 编译与热更新（开发模式）

```sh
npm run dev
```

### 类型检查、编译与压缩（生产构建）

```sh
npm run build
```

### ESLint 代码检查

```sh
npm run lint
```
