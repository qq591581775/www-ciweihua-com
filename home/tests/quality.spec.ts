import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join } from 'node:path'
import { describe, expect, it } from 'vitest'

const SKIP = new Set(['node_modules', 'dist', '.nuxt', '.output', '.vite', 'public', '.data'])

function collectVue(dir: string, acc: string[] = []): string[] {
  let entries: ReturnType<typeof readdirSync>
  try {
    entries = readdirSync(dir, { withFileTypes: true })
  } catch {
    return acc
  }
  for (const entry of entries) {
    if (entry.name.startsWith('.') && entry.name !== '.') continue
    const full = join(dir, entry.name)
    if (entry.isDirectory()) {
      if (SKIP.has(entry.name)) continue
      collectVue(full, acc)
    } else if (entry.name.endsWith('.vue')) {
      acc.push(full)
    }
  }
  return acc
}

const files = collectVue('.')
const sources = new Map(files.map((file) => [file, readFileSync(file, 'utf8')]))

function templateOf(source: string): string {
  const matched = source.match(/<template>([\s\S]*)<\/template>/)
  return matched ? matched[1] : ''
}

describe('页面底线质量', () => {
  it('能扫描到 Vue 文件', () => {
    expect(files.length).toBeGreaterThan(0)
  })

  it('模板里的 img 都写了 alt', () => {
    const bad = files.filter((file) =>
      Array.from(templateOf(sources.get(file)!).matchAll(/<img\b[^>]*>/g)).some(
        (m) => !/\balt\s*=/.test(m[0]),
      ),
    )
    expect(bad).toEqual([])
  })

  it('target="_blank" 的外链都带 noopener', () => {
    const bad = files.filter((file) =>
      Array.from(templateOf(sources.get(file)!).matchAll(/<a\b[^>]*target="_blank"[^>]*>/g)).some(
        (m) => !/noopener/.test(m[0]),
      ),
    )
    expect(bad).toEqual([])
  })

  it('没有 TODO、FIXME 与占位文案', () => {
    const bad = files.filter((file) => /TODO|FIXME|Lorem ipsum|占位文案/i.test(sources.get(file)!))
    expect(bad).toEqual([])
  })

  it('没有指向空锚点的链接', () => {
    const bad = files.filter((file) => /<a\b[^>]*href="#"[^>]*>/.test(templateOf(sources.get(file)!)))
    expect(bad).toEqual([])
  })

  it('样式表里没有内联 !important 滥用的临时覆盖块', () => {
    const bad = files.filter((file) => /\/\*\s*(临时|temp|hack)\b/i.test(sources.get(file)!))
    expect(bad).toEqual([])
  })
})
