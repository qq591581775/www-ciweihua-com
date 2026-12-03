<template>
    <div class="user-stat">
        <div class="grid grid-cols-2 xl:grid-cols-5 gap-4">
            <el-card
                v-for="item in overviewCards"
                :key="item.label"
                class="!border-none"
                shadow="never"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-tx-secondary text-sm">{{ item.label }}</div>
                        <div class="text-3xl font-medium mt-3">{{ item.value }}</div>
                    </div>
                    <icon :name="item.icon" :size="34" color="var(--el-color-primary)" />
                </div>
            </el-card>
        </div>

        <el-card class="!border-none mt-4" shadow="never">
            <template #header>
                <div class="flex items-center justify-between">
                    <span class="font-medium">注册趋势</span>
                    <el-radio-group v-model="days" size="small" @change="getData">
                        <el-radio-button :value="7">近7天</el-radio-button>
                        <el-radio-button :value="30">近30天</el-radio-button>
                        <el-radio-button :value="90">近90天</el-radio-button>
                    </el-radio-group>
                </div>
            </template>
            <v-charts v-loading="loading" style="height: 360px" :option="trendOption" autoresize />
        </el-card>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
            <el-card class="!border-none" shadow="never">
                <template #header>
                    <span class="font-medium">注册终端分布</span>
                </template>
                <v-charts
                    v-loading="loading"
                    style="height: 320px"
                    :option="terminalOption"
                    autoresize
                />
            </el-card>
            <el-card class="!border-none" shadow="never">
                <template #header>
                    <span class="font-medium">性别分布（实名用户）</span>
                </template>
                <v-charts v-loading="loading" style="height: 320px" :option="sexOption" autoresize />
            </el-card>
        </div>
    </div>
</template>

<script lang="ts" setup name="userStat">
import vCharts from 'vue-echarts'

import { apiUserStatIndex } from '@/api/user/stat'
import useSettingStore from '@/stores/modules/setting'
import { setupEcharts } from '@/utils/echarts'
import { calcColor } from '@/utils/util'

// 图表按需注册跟随本页加载，避免把 echarts + zrender 拖进首屏公共包
setupEcharts()

interface StatItem {
    name: string
    value: number
}

const settingStore = useSettingStore()
const loading = ref(false)
const days = ref(30)

const statData = reactive({
    overview: {
        total_users: 0,
        today_new: 0,
        week_new: 0,
        today_active: 0,
        identity_users: 0
    },
    register_trend: {
        dates: [] as string[],
        values: [] as number[]
    },
    terminal: [] as StatItem[],
    sex: [] as StatItem[]
})

const overviewCards = computed(() => [
    { label: '用户总数', value: statData.overview.total_users, icon: 'el-icon-User' },
    { label: '今日新增', value: statData.overview.today_new, icon: 'el-icon-TrendCharts' },
    { label: '近7日新增', value: statData.overview.week_new, icon: 'el-icon-DataBoard' },
    { label: '今日活跃', value: statData.overview.today_active, icon: 'el-icon-View' },
    { label: '实名认证', value: statData.overview.identity_users, icon: 'el-icon-Postcard' }
])

// 图表配色
const palette = computed(() => [
    settingStore.theme,
    '#5AD8A6',
    '#F6BD16',
    '#E8684A',
    '#6DC8EC',
    '#9270CA',
    '#FF9D4D'
])

// 注册趋势折线图
const trendOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    grid: { left: 8, right: 24, top: 30, bottom: 8, containLabel: true },
    xAxis: {
        type: 'category',
        boundaryGap: false,
        data: statData.register_trend.dates,
        axisLabel: { formatter: (value: string) => value.slice(5) }
    },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
        {
            name: '新增用户',
            type: 'line',
            smooth: true,
            symbolSize: 6,
            data: statData.register_trend.values,
            lineStyle: { width: 2, color: settingStore.theme },
            itemStyle: { color: settingStore.theme },
            areaStyle: {
                color: {
                    type: 'linear',
                    x: 0,
                    y: 0,
                    x2: 0,
                    y2: 1,
                    colorStops: [
                        { offset: 0, color: calcColor(settingStore.theme, 0.35) },
                        { offset: 1, color: calcColor(settingStore.theme, 0.02) }
                    ]
                }
            }
        }
    ]
}))

// 环形饼图
const buildPieOption = (title: string, data: StatItem[]) => ({
    color: palette.value,
    tooltip: { trigger: 'item', formatter: '{b}：{c}（{d}%）' },
    legend: { bottom: 0, icon: 'circle', itemWidth: 8, itemHeight: 8 },
    series: [
        {
            name: title,
            type: 'pie',
            radius: ['45%', '68%'],
            center: ['50%', '45%'],
            avoidLabelOverlap: true,
            itemStyle: { borderRadius: 6, borderColor: '#fff', borderWidth: 2 },
            label: { formatter: '{b} {d}%' },
            data: data
        }
    ]
})

const terminalOption = computed(() => buildPieOption('注册终端', statData.terminal))
const sexOption = computed(() => buildPieOption('性别', statData.sex))

// 获取看板数据
const getData = async () => {
    loading.value = true
    try {
        const data: any = await apiUserStatIndex({ days: days.value })
        statData.overview = data.overview
        statData.register_trend = data.register_trend
        statData.terminal = data.terminal
        statData.sex = data.sex
    } finally {
        loading.value = false
    }
}

onActivated(() => {
    getData()
})

getData()
</script>
