import { execFileSync } from 'node:child_process'

const output = execFileSync('git', ['status', '--porcelain', '--', '../www'], {
  encoding: 'utf8',
})

if (output.trim()) {
  console.error('www/ 与当前源码不一致。')
  console.error('请检查并提交重新生成的 www/：')
  console.error(output)
  process.exit(1)
}

console.log('www is in sync')
