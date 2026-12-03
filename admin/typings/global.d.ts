/// <reference types="vite/client" />

// css-color-function 未随包提供类型声明，src/utils/theme.ts 依赖此声明
declare module 'css-color-function'

declare module 'virtual:svg-icons-names' {
    const content: string[]
    export default content
}

// @wangeditor/editor-for-vue 的 package.json exports 未暴露 dist/src/index.d.ts，补齐声明避免 TS7016
declare module '@wangeditor/editor-for-vue' {
    export const Editor: any
    export const Toolbar: any
}
