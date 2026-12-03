import request from '@/utils/request'

// 集成中心：五类通道与默认通道选项
export function apiIntegrationOptions(params?: object) {
    return request.get({ url: '/sys.integration/options', params })
}

// 集成中心：读取配置（密钥已打码）
export function apiIntegrationConfig(params?: object) {
    return request.get({ url: '/sys.integration/config', params })
}

// 集成中心：保存某个区域的配置
export function apiIntegrationSave(params: object) {
    return request.post({ url: '/sys.integration/save', params })
}

// 集成中心：连通性测试
export function apiIntegrationTest(params: object) {
    return request.post({ url: '/sys.integration/test', params })
}
