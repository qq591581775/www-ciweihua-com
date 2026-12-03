import type { DefineComponent } from 'vue'

/**
 * vue-cropper 1.1.4 自带的 typings/index.d.ts 会反向 import 包内 lib/index.ts，
 * 而后者又引用了没有声明的 .vue 文件（TS7016）。这里用 tsconfig paths 接管类型入口，
 * 运行时仍然解析 node_modules 里的 ES 产物，不影响打包。
 */
export const VueCropper: DefineComponent<Record<string, any>, Record<string, any>, any>
export const globalCropper: { version: string; install: (app: any) => void }
declare const plugin: typeof globalCropper
export default plugin
