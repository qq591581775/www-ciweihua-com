import * as fs from 'node:fs'
import * as path from 'node:path'

import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers'
import Components from 'unplugin-vue-components/vite'
import { fileURLToPath, URL } from 'url'
import { defineConfig } from 'vite'
import { createSvgIconsPlugin } from 'vite-plugin-svg-icons'
import vueSetupExtend from 'vite-plugin-vue-setup-extend'
// import legacyPlugin from '@vitejs/plugin-legacy'
// https://vitejs.dev/config/

const configDir = fileURLToPath(new URL('.', import.meta.url))

function getElementPlusStylePaths() {
    const componentsDir = path.resolve(
        configDir,
        'node_modules',
        'element-plus',
        'es',
        'components'
    )
    const componentDirs = fs.readdirSync(componentsDir)

    const stylePaths: string[] = []

    // 遍历每个组件文件夹，检查是否有 `style/css` 文件
    componentDirs.forEach((dir) => {
        const stylePath = path.join(componentsDir, dir, 'style', 'index.mjs')
        if (fs.existsSync(stylePath)) {
            stylePaths.push(`element-plus/es/components/${dir}/style/css`)
        }
    })

    return stylePaths
}

export default defineConfig({
    base: '/admin/',
    server: {
        host: '0.0.0.0',
        hmr: true,
        open: true
    },
    plugins: [
        vue(),
        // 业务代码大量直接使用 ref / computed / watch / useRouter 等组合式 API，
        // 全靠这里按需注入 import；删掉会让 dev 与 build 产物都出现 ReferenceError。
        AutoImport({
            imports: ['vue', 'vue-router'],
            resolvers: [ElementPlusResolver()]
        }),
        Components({
            directoryAsNamespace: true,
            resolvers: [ElementPlusResolver()]
        }),
        createSvgIconsPlugin({
            // 配置路劲在你的src里的svg存放文件
            iconDirs: [fileURLToPath(new URL('./src/assets/icons', import.meta.url))],
            symbolId: 'local-icon-[dir]-[name]'
        }),
        vueSetupExtend()
    ],
    resolve: {
        alias: [{ find: '@', replacement: fileURLToPath(new URL('./src', import.meta.url)) }]
    },
    css: {
        preprocessorOptions: {
            scss: {
                api: 'modern-compiler'
            }
        }
    },
    optimizeDeps: {
        // 确保不重复包含这些依赖
        include: ['@wangeditor/editor-for-vue', 'vue-echarts', ...getElementPlusStylePaths()]
    },
    build: {
        // 第三方库固有体积：element-plus ~807kB、@wangeditor ~812kB、echarts ~606kB。
        // 三者都已各自独立成 chunk（见下方 manualChunks 按包名拆分），核心业务代码走路由懒加载，
        // 调高阈值只是不再对「库本身大」报警，不掩盖任何业务代码拆分问题。
        chunkSizeWarningLimit: 900,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        const pkg = id.toString().split('node_modules/')[1].split('/')[0].toString()
                        // 纯重导出的适配包（vue-demi / lodash-unified）：内容被 tree-shake 后
                        // 单独成 chunk 只剩空文件，rollup 会报 "Generated an empty chunk"。
                        // 交回 rollup 自行归并，警告即消失。
                        if (pkg === 'vue-demi' || pkg === 'lodash-unified') {
                            return
                        }
                        return pkg
                    }
                }
            }
        }
    },
    define: {
        __VUE_PROD_DEVTOOLS__: false,
        __VUE_OPTIONS_API__: true,
        __VUE_PROD_HYDRATION__: true,
        __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: false
    }
})
