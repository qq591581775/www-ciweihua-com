import { cp, mkdir, readFile, readdir, rm, writeFile } from 'node:fs/promises'
import { join } from 'node:path'

const DIST_DIR = '../www'
// 固定构建时间戳，避免 Nuxt 把当前时间写进产物造成每次 generate 都产生 diff。
const BUILD_TIMESTAMP = 1700000000000
const TEXT_FILE = /\.(?:html|json)$/
const TIMESTAMP_PATTERN = /(?<!\+)\b\d{13}\b/g

async function normalizeDirectory(directory) {
  let normalized = 0
  for (const entry of await readdir(directory, { withFileTypes: true })) {
    const path = join(directory, entry.name)
    if (entry.isDirectory()) {
      normalized += await normalizeDirectory(path)
      continue
    }
    if (!entry.isFile() || !TEXT_FILE.test(entry.name)) continue

    const text = await readFile(path, 'utf8')
    const next = text.replace(TIMESTAMP_PATTERN, String(BUILD_TIMESTAMP))
    if (next === text) continue

    await writeFile(path, next)
    normalized += 1
  }
  return normalized
}

// www 同时承载后台产物与 PHP 入口，只清前台自己的产物
const KEEP = new Set([
  'admin',
  'index.php',
  'router.php',
  'static',
  'uploads',
  '.well-known',
  '.deploy-status',
  '.gitignore',
])
await mkdir(DIST_DIR, { recursive: true })
for (const entry of await readdir(DIST_DIR)) {
  if (KEEP.has(entry)) continue
  await rm(join(DIST_DIR, entry), { recursive: true, force: true })
}
await cp('.output/public', DIST_DIR, { recursive: true })

// export 会清空 www/，站点根自己的忽略项在这里重建
await writeFile(
  join(DIST_DIR, '.gitignore'),
  '# www/ 站点根：产物入库，仅忽略运行期生成的文件\n.deploy-status\n.well-known/\n',
)
const normalized = await normalizeDirectory(DIST_DIR)
console.log(`www exported: ${normalized} timestamped text files normalized`)
