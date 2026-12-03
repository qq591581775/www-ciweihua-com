/**
 * 滑块拼图验证的纯逻辑（借鉴 CRMEB `verifition` 的交互形态）
 *
 * 注意：这是纯前端人机校验，只能防误触/脚本直连，不替代服务端验证码；
 * CRMEB 版本依赖 ajCaptcha 后端接口与 crypto-js AES，本项目暂无该契约，故不引入。
 */
export interface PuzzlePosition {
    /** 缺口左上角 x（同时也是滑块需要拖动到的目标距离） */
    x: number
    y: number
    /** 背景色相，用于随机化每次验证的图案 */
    hue: number
}

export const randomPuzzle = (
    width = 310,
    height = 155,
    blockSize = 42,
    random: () => number = Math.random
): PuzzlePosition => {
    const minX = Math.min(blockSize, Math.max(0, width - blockSize - 10))
    const maxX = Math.max(minX, width - blockSize - 10)
    const minY = Math.min(10, Math.max(0, height - blockSize))
    const maxY = Math.max(minY, height - blockSize - 10)
    return {
        x: Math.round(minX + random() * (maxX - minX)),
        y: Math.round(minY + random() * (maxY - minY)),
        hue: Math.round(random() * 360)
    }
}

/** 拖动位置与目标缺口偏差在容差内即通过 */
export const isPuzzlePassed = (dragX: number, targetX: number, tolerance = 8): boolean =>
    Math.abs(dragX - targetX) <= tolerance

export const clampDrag = (x: number, max: number): number => Math.max(0, Math.min(max, x))

/** 背景图案：用色相生成渐变，避免依赖外部图片资源 */
export const puzzleBackground = (hue: number): string =>
    `linear-gradient(135deg, hsl(${hue}, 62%, 68%) 0%, hsl(${(hue + 48) % 360}, 68%, 52%) 55%, hsl(${(hue + 96) % 360}, 60%, 42%) 100%)`
