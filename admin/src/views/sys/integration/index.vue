<!-- 集成中心：云存储 / 短信 / 邮箱 / 机器人四类通道统一配置 -->
<template>
    <div class="integration-center">
        <el-card shadow="never" class="!border-none">
            <div class="head">
                <div>
                    <h3 class="title">集成中心</h3>
                    <p class="desc">同一处维护云存储、短信、邮箱与机器人。密钥字段显示为掩码，原样保存不会覆盖真实值。</p>
                </div>
                <div class="head-actions">
                    <el-button @click="loadConfig">重新读取</el-button>
                    <el-button type="primary" :loading="saving" @click="handleSave">保存当前区域</el-button>
                </div>
            </div>

            <el-tabs v-model="activeArea" class="area-tabs" @tab-change="handleAreaChange">
                <el-tab-pane v-for="(area, key) in areas" :key="key" :label="area.title" :name="key">
                    <div class="area-panel">
                        <div class="area-bar">
                            <div class="area-note">
                                <span class="dot"></span>
                                {{ area.title }} · {{ Object.keys(area.options).length }} 个通道
                            </div>
                            <div class="test-bar">
                                <el-input
                                    v-if="'sms' === key"
                                    v-model="testForm.mobile"
                                    class="test-input"
                                    placeholder="测试手机号"
                                />
                                <el-input
                                    v-else-if="'mail' === key"
                                    v-model="testForm.email"
                                    class="test-input"
                                    placeholder="测试收件邮箱"
                                />
                                <el-select
                                    v-else-if="'bot' === key"
                                    v-model="testForm.channel"
                                    class="test-input"
                                    placeholder="测试通道"
                                >
                                    <el-option
                                        v-for="(label, name) in area.options"
                                        :key="name"
                                        :label="label"
                                        :value="name"
                                    />
                                </el-select>
                                <el-button :loading="testing" @click="handleTest">保存并测试</el-button>
                            </div>
                        </div>

                        <el-tabs v-model="activeChannel[key]" type="card" class="channel-tabs">
                            <el-tab-pane
                                v-for="tab in channelTabs(key)"
                                :key="tab.name"
                                :label="tab.label"
                                :name="tab.name"
                            >
                                <div v-if="fieldsFor(key, tab.name).length" class="field-grid">
                                    <div
                                        v-for="field in fieldsFor(key, tab.name)"
                                        :key="field.path"
                                        class="field-item"
                                    >
                                        <label class="field-label">
                                            {{ field.label }}
                                            <span class="field-path">{{ field.path }}</span>
                                        </label>
                                        <el-select
                                            v-if="'select' === field.type"
                                            :model-value="field.value"
                                            class="w-full"
                                            @update:model-value="setField(key, tab.name, field.path, $event)"
                                        >
                                            <el-option
                                                v-for="(label, name) in field.options"
                                                :key="name"
                                                :label="label"
                                                :value="name"
                                            />
                                        </el-select>
                                        <el-switch
                                            v-else-if="'bool' === field.type"
                                            :model-value="field.value"
                                            @update:model-value="setField(key, tab.name, field.path, $event)"
                                        />
                                        <el-input-number
                                            v-else-if="'number' === field.type"
                                            :model-value="field.value"
                                            :controls="false"
                                            class="w-full"
                                            @update:model-value="setField(key, tab.name, field.path, $event)"
                                        />
                                        <el-input
                                            v-else-if="'json' === field.type"
                                            :model-value="field.value"
                                            type="textarea"
                                            :rows="4"
                                            placeholder="JSON 格式"
                                            @update:model-value="setField(key, tab.name, field.path, $event)"
                                        />
                                        <el-input
                                            v-else
                                            :model-value="field.value"
                                            :type="field.secret ? 'password' : 'text'"
                                            :show-password="field.secret"
                                            :placeholder="'请输入' + field.label"
                                            @update:model-value="setField(key, tab.name, field.path, $event)"
                                        />
                                    </div>
                                </div>
                                <el-empty v-else description="该通道暂无配置项" :image-size="72" />
                            </el-tab-pane>
                        </el-tabs>

                        <div v-if="lastResult" class="result-bar">
                            <el-alert
                                :title="'最近一次测试：' + lastResult.area"
                                :description="JSON.stringify(lastResult)"
                                type="success"
                                :closable="true"
                            />
                        </div>
                    </div>
                </el-tab-pane>
            </el-tabs>
        </el-card>
    </div>
</template>

<script lang="ts" setup name="integration">
import { reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import {
    apiIntegrationConfig,
    apiIntegrationOptions,
    apiIntegrationSave,
    apiIntegrationTest
} from '@/api/sys/integration'

type Dict = Record<string, any>
type Field = {
    path: string
    label: string
    type: 'string' | 'number' | 'bool' | 'json' | 'select'
    secret: boolean
    value: any
    options?: Dict
}

const areas = ref<Dict>({})
const configs = reactive<Dict>({})
const activeArea = ref('storage')
const activeChannel = reactive<Dict>({})
const saving = ref(false)
const testing = ref(false)
const lastResult = ref<Dict | null>(null)
const testForm = reactive({ mobile: '', email: '', channel: '' })

const LABELS: Dict = {
    default: '默认通道',
    driver: '发送通道',
    sign: '短信签名',
    templates: '场景模板',
    app_id: 'AppID',
    app_secret: 'AppSecret',
    access_key: 'AccessKey',
    access_key_id: 'AccessKey ID',
    access_key_secret: 'AccessKey Secret',
    secret_key: 'SecretKey',
    secret_id: 'SecretId',
    bucket: '存储桶',
    region: '地域',
    domain: '访问域名',
    endpoint: 'Endpoint',
    root: '本地根目录',
    prefix: '路径前缀',
    host: 'SMTP 主机',
    port: '端口',
    user: '账号',
    pass: '密码',
    secure: '加密方式',
    from: '发信人',
    from_name: '发信人名称',
    timeout: '超时秒数',
    api_key: 'API Key',
    api_user: 'API User',
    webhook: 'Webhook',
    token: 'Token',
    secret: '签名密钥',
    private_key: '私钥',
    gateway: '网关地址',
    enabled: '启用',
    name: '通道名称',
    icon: '图标',
    sort: '排序',
    remark: '备注',
    url: '地址'
}

const labelOf = (path: string): string => {
    const key = path.split('.').pop() || path
    return LABELS[key] || key
}

const isPlainObject = (value: any): boolean =>
    null !== value && 'object' === typeof value && !Array.isArray(value)

const flatten = (source: any, prefix = ''): Field[] => {
    if (!isPlainObject(source)) {
        return [
            {
                path: prefix,
                label: labelOf(prefix || '配置'),
                type: Array.isArray(source) ? 'json' : 'string',
                secret: false,
                value: Array.isArray(source) ? JSON.stringify(source) : source
            }
        ]
    }
    const rows: Field[] = []
    Object.keys(source).forEach((key) => {
        const value = source[key]
        const path = prefix ? `${prefix}.${key}` : key
        if (isPlainObject(value)) {
            rows.push(...flatten(value, path))
            return
        }
        const type = 'boolean' === typeof value ? 'bool' : 'number' === typeof value ? 'number' : Array.isArray(value) ? 'json' : 'string'
        rows.push({
            path,
            label: labelOf(path),
            type,
            secret: /(secret|private|pass|api_?key|token|apikey)/i.test(key),
            value: Array.isArray(value) ? JSON.stringify(value) : value
        })
    })
    return rows
}

const BASE_AREAS = ['storage', 'sms', 'mail', 'bot']

const channelTabs = (area: string) => {
    const options = areas.value[area]?.options || {}
    const tabs = Object.keys(options).map((name) => ({ name, label: options[name] }))
    if (BASE_AREAS.includes(area)) {
        tabs.unshift({ name: '__base', label: '基础设置' })
    }
    return tabs
}

const baseSource = (area: string): Dict | null => {
    const root = configs[area]
    if (!isPlainObject(root)) {
        return null
    }
    const driverKeys = Object.keys(areas.value[area]?.options || {})
    const base: Dict = {}
    Object.keys(root).forEach((key) => {
        if (!driverKeys.includes(key)) {
            base[key] = root[key]
        }
    })
    return Object.keys(base).length ? base : null
}

const currentSource = (area: string, channel: string): any => {
    if ('__base' === channel) {
        return baseSource(area)
    }
    return configs[area]?.[channel] ?? {}
}

const fieldsFor = (area: string, channel: string): Field[] => {
    const source = currentSource(area, channel)
    if (null === source || undefined === source) {
        return []
    }
    if (Array.isArray(source)) {
        if (0 === source.length) {
            return []
        }
        return [
            {
                path: '',
                label: 'JSON 配置',
                type: 'json',
                secret: false,
                value: JSON.stringify(source, null, 2)
            }
        ]
    }
    const rows = flatten(source)
    return rows.map((field) =>
        'default' === field.path || 'driver' === field.path
            ? { ...field, type: 'select' as const, options: areas.value[area]?.options || {} }
            : field
    )
}

const setField = (area: string, channel: string, path: string, value: any) => {
    const source = currentSource(area, channel)
    if (!source) {
        return
    }
    if ('' === path) {
        try {
            configs[area][channel] = JSON.parse(value)
        } catch {
            configs[area][channel] = value
        }
        return
    }
    const keys = path.split('.')
    let target = source
    for (let i = 0; i < keys.length - 1; i++) {
        target = target[keys[i]]
        if (!target) {
            return
        }
    }
    const last = keys[keys.length - 1]
    if (Array.isArray(target[last]) || isPlainObject(target[last])) {
        try {
            target[last] = JSON.parse(value)
        } catch {
            target[last] = value
        }
        return
    }
    target[last] = value
}

const initChannels = () => {
    Object.keys(areas.value).forEach((area) => {
        const names = Object.keys(areas.value[area]?.options || {})
        const current = activeChannel[area]
        if (!current) {
            activeChannel[area] = BASE_AREAS.includes(area) ? '__base' : names[0] || ''
        }
        if (names.length && !names.includes(activeChannel[area]) && '__base' !== activeChannel[area]) {
            activeChannel[area] = names[0]
        }
    })
}

const loadConfig = async () => {
    const [optionsRes, configRes] = await Promise.all([apiIntegrationOptions(), apiIntegrationConfig()])
    areas.value = optionsRes.areas || {}
    Object.keys(configs).forEach((key) => delete configs[key])
    Object.assign(configs, configRes || {})
    initChannels()
}

const handleAreaChange = () => {
    lastResult.value = null
    testForm.channel = ''
}

const handleSave = async () => {
    if (!activeArea.value) {
        return
    }
    saving.value = true
    try {
        await apiIntegrationSave({ area: activeArea.value, config: configs[activeArea.value] })
        ElMessage.success('保存成功')
        await loadConfig()
    } finally {
        saving.value = false
    }
}

const handleTest = async () => {
    const params: Dict = {}
    if ('sms' === activeArea.value) {
        if (!testForm.mobile) {
            ElMessage.error('请先填写测试手机号')
            return
        }
        params.mobile = testForm.mobile
    }
    if ('mail' === activeArea.value) {
        if (!testForm.email) {
            ElMessage.error('请先填写测试邮箱')
            return
        }
        params.email = testForm.email
    }
    if ('bot' === activeArea.value) {
        params.channel = testForm.channel || activeChannel[activeArea.value]
        if (!params.channel) {
            ElMessage.error('请选择测试通道')
            return
        }
    }
    testing.value = true
    try {
        await apiIntegrationSave({ area: activeArea.value, config: configs[activeArea.value] })
        const result = await apiIntegrationTest({ area: activeArea.value, params })
        lastResult.value = result
        ElMessage.success('测试通过')
        await loadConfig()
    } finally {
        testing.value = false
    }
}

loadConfig()
</script>

<style lang="scss" scoped>
.integration-center {
    .head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 24px;
        margin-bottom: 8px;
    }
    .title {
        margin: 0;
        font-size: 20px;
        font-weight: 600;
        color: #1f2937;
    }
    .desc {
        margin: 6px 0 0;
        font-size: 13px;
        color: #6b7280;
    }
    .head-actions {
        display: flex;
        gap: 8px;
        flex-shrink: 0;
    }
    .area-panel {
        padding-top: 4px;
    }
    .area-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 12px;
    }
    .area-note {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: #4b5563;
    }
    .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #0f766e;
    }
    .test-bar {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .test-input {
        width: 200px;
    }
    .field-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px 28px;
        padding: 8px 4px 4px;
    }
    .field-item {
        min-width: 0;
    }
    .field-label {
        display: flex;
        align-items: baseline;
        gap: 8px;
        margin-bottom: 6px;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
    }
    .field-path {
        font-size: 11px;
        font-weight: 400;
        color: #9ca3af;
        word-break: break-all;
    }
    .result-bar {
        margin-top: 16px;
    }
}
</style>
