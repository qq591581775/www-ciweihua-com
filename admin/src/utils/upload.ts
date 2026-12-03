import { ContentTypeEnum } from '@/enums/requestEnums'
import request from '@/utils/request'

/**
 * 上传相关纯函数与默认上传实现
 * 借鉴 CRMEB `cropperImg` 的 base64 → File → FormData 流程，但改为走本项目的
 * axios 拦截器（token / version / 统一错误提示），不另起一个 fetch 通道。
 */

/** dataURL 转 File（裁剪组件 getCropData 返回 base64） */
export const dataUrlToFile = (dataUrl: string, filename = 'crop'): File => {
    const [header, body = ''] = dataUrl.split(',')
    const mime = header.match(/:(.*?);/)?.[1] || 'image/png'
    const suffix = mime.split('/')[1] || 'png'
    const binary = atob(body)
    const bytes = new Uint8Array(binary.length)
    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i)
    }
    return new File([bytes], `${filename}.${suffix}`, { type: mime })
}

/** 兼容后端可能返回的几种上传结果结构，统一提取可写进表单的图片地址 */
export const extractUploadUrl = (res: unknown): string => {
    if (typeof res === 'string') return res
    if (!res || typeof res !== 'object') return ''
    const data = res as Record<string, any>
    const candidates = [data.url, data.uri, data.path, data.file?.url, data.data?.url]
    return candidates.find((item) => typeof item === 'string' && item.length > 0) || ''
}

/** 裁剪结果的默认上传入口：与 el-upload 使用同一个 /file/image 接口 */
export const uploadImage = (file: File) => {
    const formData = new FormData()
    formData.append('file', file)
    return request.post({
        url: '/file/image',
        data: formData,
        headers: { 'Content-Type': ContentTypeEnum.FORM_DATA }
    })
}
