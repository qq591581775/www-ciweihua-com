<!-- 维护 > 系统信息 -->
<template>
    <div v-loading="loading">
        <el-card class="!border-none mb-4" shadow="never">
            <template #header>
                <div class="flex items-center justify-between">
                    <span class="card-title">系统信息</span>
                    <el-button type="primary" size="small" @click="getData">刷新</el-button>
                </div>
            </template>

            <div class="font-bold">版本信息</div>
            <el-table class="mt-2" :data="[systemInfo.version]">
                <el-table-column prop="name" label="平台名称" min-width="440" />
                <el-table-column prop="version" label="当前版本" min-width="340" />
                <el-table-column label="获取渠道" min-width="220">
                    <template #default="{ row }">
                        <a v-if="row.channel?.website" :href="row.channel.website" target="_blank">
                            <el-button type="success" size="small">官网</el-button>
                        </a>
                        <a
                            v-if="row.channel?.gitee"
                            class="ml-2"
                            :href="row.channel.gitee"
                            target="_blank"
                        >
                            <el-button type="danger" size="small">Gitee</el-button>
                        </a>
                        <span v-if="!row.channel?.website && !row.channel?.gitee">-</span>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="font-bold">商业授权</div>
            <el-table class="mt-2" :data="[systemInfo.license.commercial]">
                <el-table-column label="产品证书编号" min-width="440">
                    <template #default="{ row }">
                        <span class="text-danger">{{ row.status }}</span>
                    </template>
                </el-table-column>
                <el-table-column label="" min-width="340" />
                <el-table-column label="操作" min-width="220">
                    <template #default="{ row }">
                        <a :href="row.url" target="_blank">{{ row.action }}</a>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="font-bold">去版权服务</div>
            <el-table class="mt-2" :data="[systemInfo.license.copyright]">
                <el-table-column label="授权服务" min-width="440">
                    <template #default="{ row }">{{ row.status }}</template>
                </el-table-column>
                <el-table-column label="" min-width="340" />
                <el-table-column label="操作" min-width="220">
                    <template #default="{ row }">
                        <a :href="row.url" target="_blank">{{ row.action }}</a>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="font-bold">服务器信息</div>
            <el-table class="mt-2" :data="systemInfo.server">
                <el-table-column prop="param" label="环境" min-width="440" />
                <el-table-column prop="require" label="要求" min-width="340" />
                <el-table-column prop="value" label="状态" min-width="220" />
            </el-table>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="font-bold">系统环境要求</div>
            <el-table class="mt-2" :data="systemInfo.env">
                <el-table-column prop="option" label="环境" min-width="440" />
                <el-table-column prop="require" label="要求" min-width="340" />
                <el-table-column label="状态" min-width="220">
                    <template #default="{ row }">
                        <el-tag :type="statusTagType(row.status)" size="small">
                            {{ row.value }}
                        </el-tag>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>

        <el-card class="!border-none mb-4" shadow="never">
            <div class="font-bold">权限状态</div>
            <el-table class="mt-2" :data="systemInfo.auth">
                <el-table-column prop="dir" label="目录" min-width="440" />
                <el-table-column prop="require" label="要求" min-width="340" />
                <el-table-column label="状态" min-width="220">
                    <template #default="{ row }">
                        <el-tag :type="statusTagType(row.status)" size="small">
                            {{ row.value }}
                        </el-tag>
                    </template>
                </el-table-column>
            </el-table>
        </el-card>

        <el-card class="!border-none" shadow="never">
            <div class="font-bold">启动进程</div>
            <el-table class="mt-2" :data="systemInfo.process">
                <el-table-column prop="label" label="项目" min-width="440" />
                <el-table-column label="状态" min-width="340">
                    <template #default="{ row }">
                        <el-tag :type="statusTagType(row.status)" size="small">
                            {{ row.value }}
                        </el-tag>
                    </template>
                </el-table-column>
                <el-table-column prop="remark" label="说明" min-width="220" />
            </el-table>
        </el-card>
    </div>
</template>

<script lang="ts" setup name="maintSystemInfo">
import { apiMaintSystemInfo } from '@/api/maint/systemInfo'

const loading = ref(false)

interface MaintSystemInfo {
    version: {
        name: string
        version: string
        channel: { website: string; gitee: string }
    }
    license: {
        commercial: { status: string; action: string; url: string }
        copyright: { status: string; action: string; url: string }
    }
    server: Array<{ param: string; require: string; value: string }>
    env: Array<{ option: string; require: string; status: number; value: string; remark: string }>
    auth: Array<{ dir: string; require: string; status: number; value: string; remark: string }>
    process: Array<{ label: string; status: number; value: string; remark: string }>
}

const systemInfo = reactive<MaintSystemInfo>({
    version: {
        name: '',
        version: '',
        channel: { website: '', gitee: '' }
    },
    license: {
        commercial: { status: '', action: '', url: '' },
        copyright: { status: '', action: '', url: '' }
    },
    server: [], // 服务器信息
    env: [], // 系统环境要求
    auth: [], // 权限状态
    process: [] // 启动进程
})

// 0-异常 1-正常 2-不适用/未知
const statusTagType = (status: number) => {
    if (status === 1) return 'success'
    if (status === 0) return 'danger'
    return 'info'
}

const getData = () => {
    loading.value = true
    apiMaintSystemInfo()
        .then((res: MaintSystemInfo) => {
            systemInfo.version = res.version
            systemInfo.license = res.license
            systemInfo.server = res.server
            systemInfo.env = res.env
            systemInfo.auth = res.auth
            systemInfo.process = res.process
        })
        .finally(() => {
            loading.value = false
        })
}

onMounted(() => {
    getData()
})
</script>
