import { createHash } from 'node:crypto'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join } from 'node:path'
import tailwindcss from '@tailwindcss/vite'

// 让同一份源码始终生成同一个 buildId，避免每次构建都改写 dist。
const SOURCE_INPUTS = [
  'app',
  'public',
  'nuxt.config.ts',
  'tailwind.config.ts',
  'package.json',
  'package-lock.json',
]

function collectFiles(relativePath: string, files: string[]): void {
  const absolutePath = join(process.cwd(), relativePath)
  const info = statSync(absolutePath)
  if (info.isDirectory()) {
    for (const entry of readdirSync(absolutePath, { withFileTypes: true })) {
      if (entry.name === '.DS_Store') continue
      collectFiles(`${relativePath}/${entry.name}`, files)
    }
    return
  }
  if (info.isFile()) files.push(relativePath)
}

const sourceFiles: string[] = []
for (const input of SOURCE_INPUTS) {
  try {
    collectFiles(input, sourceFiles)
  } catch {
    // 可选输入，例如未检出 package-lock.json 的环境
  }
}

const sourceHash = createHash('sha256')
for (const file of sourceFiles.sort()) {
  sourceHash.update(file)
  sourceHash.update(readFileSync(join(process.cwd(), file)))
}

const prerenderRoutes = [
  '/',
  '/exchange/',
  '/exchange/rose/',
  '/exchange/eustoma/',
  '/exchange/tulip/',
  '/exchange/sunflower/',
  '/exchange/hydrangea/',
  '/exchange/lily/',
  '/exchange/carnation/',
  '/exchange/peony/',
  '/exchange/ranunculus/',
  '/exchange/baby-breath/',
  '/exchange/daisy/',
  '/exchange/eucalyptus/',
  '/assets/',
  '/orders/',
  '/login/',
  '/about/',
]

export default defineNuxtConfig({
  compatibilityDate: '2026-11-01',
  buildId: sourceHash.digest('hex').slice(0, 16),
  devtools: { enabled: false },

  runtimeConfig: {
    public: {
      // 生产环境由同域 /api 提供；本地联调可设 NUXT_PUBLIC_API_BASE=http://127.0.0.1:8977/api
      apiBase: process.env.NUXT_PUBLIC_API_BASE || '/api',
    },
  },

  modules: ['@nuxt/eslint'],

  vite: {
    plugins: [tailwindcss()],
  },

  css: ['~/assets/css/main.css'],

  app: {
    head: {
      htmlAttrs: { lang: 'zh-CN' },
      title: '刺猬花交易所｜花材实时行情、K 线与撮合交易',
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        {
          name: 'description',
          content:
            '刺猬花交易所提供玫瑰、洋桔梗、郁金香等 12 个鲜切花品种的实时行情、K 线与五档盘口，支持限价与市价委托撮合，新账户赠送体验金。',
        },
        { name: 'theme-color', content: '#ffffff' },
      ],
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
        { rel: 'apple-touch-icon', href: '/favicon.svg' },
      ],
    },
  },

  experimental: {
    // 静态站点的部分 Chromium 环境无法解析 Nuxt 生成的 #entry import map。
    entryImportMap: false,
    prerenderErrorPages: true,
  },

  nitro: {
    prerender: {
      // 只生成规范 URL；关闭链接抓取，避免 /exchange 与 /exchange/ 重复写同一文件。
      crawlLinks: false,
      routes: prerenderRoutes,
    },
  },
})
