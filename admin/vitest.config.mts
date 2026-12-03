import { fileURLToPath } from 'node:url'

import vue from '@vitejs/plugin-vue'
import AutoImport from 'unplugin-auto-import/vite'
import Components from 'unplugin-vue-components/vite'
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers'
import { defineConfig } from 'vitest/config'

export default defineConfig({
    plugins: [
        vue(),
        // 与 vite.config.mts 保持一致的自动导入 / 按需组件解析；
        // dts:false 避免测试运行时改写 auto-imports.d.ts 与 components.d.ts
        AutoImport({
            dts: false,
            imports: ['vue', 'vue-router'],
            resolvers: [ElementPlusResolver()]
        }),
        Components({
            dts: false,
            directoryAsNamespace: true,
            resolvers: [ElementPlusResolver({ importStyle: false })]
        })
    ],
    resolve: {
        alias: [
            {
                find: /^virtual:svg-icons-names$/,
                replacement: fileURLToPath(
                    new URL('./tests/stubs/svg-icons-names.ts', import.meta.url)
                )
            },
            { find: /^@\//, replacement: fileURLToPath(new URL('./src/', import.meta.url)) }
        ]
    },
    test: {
        environment: 'jsdom',
        include: ['tests/**/*.test.ts'],
        restoreMocks: true
    }
})
