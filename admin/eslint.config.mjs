import eslintConfigPrettier from '@vue/eslint-config-prettier'
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript'
import simpleImportSort from 'eslint-plugin-simple-import-sort'
import pluginVue from 'eslint-plugin-vue'

export default defineConfigWithVueTs(
    {
        name: 'app/files-to-lint',
        files: ['**/*.{ts,mts,tsx,vue}']
    },
    {
        name: 'app/files-to-ignore',
        ignores: [
            '.vscode/**',
            '.idea/**',
            'dist/**',
            'node_modules/**',
            'public/**',
            'auto-imports.d.ts',
            'components.d.ts',
            '.eslintrc-auto-import.json'
        ]
    },
    pluginVue.configs['flat/essential'],
    vueTsConfigs.recommended,
    eslintConfigPrettier,
    {
        name: 'app/rules',
        plugins: {
            'simple-import-sort': simpleImportSort
        },
        rules: {
            'simple-import-sort/imports': 'error',
            'vue/multi-word-component-names': 'off',
            'no-undef': 'off',
            'vue/prefer-import-from-vue': 'off',
            'no-console': ['warn', { allow: ['warn', 'error'] }]
        },
        languageOptions: {
            globals: {
                module: 'readonly'
            }
        }
    },
    {
        name: 'app/dynamic-data-files',
        // 这些文件承载后端动态行数据、上传响应与第三方组件实例（vue-cropper 无类型），
        // 与项目既有的 Record<string, any> 数据契约一致；其余文件仍严格禁止 any。
        files: [
            'src/utils/schema.ts',
            'src/utils/schemaAction.ts',
            'src/utils/upload.ts',
            'src/utils/request/axios.ts',
            'src/hooks/useDateShortcut.ts',
            'src/components/schema-*/**/*.vue',
            'src/components/image-cropper/**/*.vue',
            'src/components/daterange-picker/**/*.vue'
        ],
        rules: {
            '@typescript-eslint/no-explicit-any': 'off'
        }
    }
)
