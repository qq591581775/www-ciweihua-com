<template>
    <div class="workbench" v-loading="loading">
        <el-card class="!border-none mb-3" shadow="never">
            <template #header>
                <div>
                    <span class="card-title">今日数据</span>
                    <span class="text-tx-secondary text-xs ml-4">
                        更新时间：{{ workbenchData.overview.time }}
                    </span>
                </div>
            </template>

            <div
                class="grid gap-3"
                :style="statGridStyle(workbenchData.overview.items.length, 160)"
            >
                <stat-card
                    v-for="(item, index) in workbenchData.overview.items"
                    :key="item.label"
                    :index="index"
                    :label="item.label"
                    :value="item.today"
                    :total="item.total"
                    :icon="statIcons[index % statIcons.length]"
                />
            </div>
        </el-card>
        <div class="function mb-4">
            <el-card class="flex-1 !border-none" shadow="never">
                <template #header>
                    <span class="card-title">常用功能</span>
                </template>
                <div class="flex flex-wrap">
                    <div
                        v-for="item in workbenchData.menu"
                        class="md:w-[12.5%] w-1/4 flex flex-col items-center"
                        :key="item.url"
                    >
                        <router-link :to="item.url" class="mb-3 flex flex-col items-center">
                            <icon :name="item.icon" size="26px" class="text-primary" />
                            <div class="mt-2">{{ item.name }}</div>
                        </router-link>
                    </div>
                </div>
            </el-card>
        </div>
        <div class="lg:flex gap-4">
            <el-card class="!border-none mb-3 lg:mb-0 w-full" shadow="never">
                <template #header>
                    <span class="card-title">新增用户趋势</span>
                </template>
                <div>
                    <v-charts
                        ref="userChart"
                        style="height: 350px"
                        :option="workbenchData.userOption"
                        autoresize
                    />
                </div>
            </el-card>
        </div>
    </div>
</template>

<script lang="ts" setup name="index">
import vCharts from 'vue-echarts'

import { apiIndex } from '@/api/index'
import useSettingStore from '@/stores/modules/setting'
import { setupEcharts } from '@/utils/echarts'
import { useComponentRef } from '@/utils/getExposeType'
import { statGridStyle } from '@/utils/statCard'

// 图表按需注册放在本页模块作用域，而不是 main.ts：
// echarts + zrender 约 780 KB，只有本页与用户统计页用到，不该进首屏公共包。
setupEcharts()

// 统计卡片图标按序号循环，与 stat-card 的 5 色循环配套
const statIcons = [
    'el-icon-DataAnalysis',
    'el-icon-User',
    'el-icon-Document',
    'el-icon-TrendCharts',
    'el-icon-Coin'
]

const settingStore = useSettingStore()
const userChart = useComponentRef(vCharts)

watch(
    () => settingStore.theme,
    () => {
        updateColor()
    }
)

// 表单数据；图与卡片的数值全部来自后端真实取数，前端不做兜底假数据
const workbenchData: any = reactive({
    overview: { items: [] }, // 今日与累计
    menu: [], // 常用功能
    userOption: {
        xAxis: {
            type: 'category',
            data: []
        },
        yAxis: {
            type: 'value',
            minInterval: 1
        },
        legend: {
            data: ['新增用户']
        },
        tooltip: {
            trigger: 'axis'
        },
        series: [
            {
                name: '新增用户',
                data: [],
                type: 'line',
                smooth: true,
                color: settingStore.theme,
                lineStyle: {
                    color: settingStore.theme,
                    width: 2
                },
                areaStyle: {
                    color: {
                        type: 'linear',
                        x: 0,
                        y: 0,
                        x2: 0,
                        y2: 1,
                        colorStops: [
                            {
                                offset: 0,
                                color: settingStore.theme
                            },
                            {
                                offset: 1,
                                color: settingStore.theme
                            }
                        ]
                    },
                    opacity: 0.1
                }
            }
        ]
    }
})

// 获取工作台主页数据
const loading = ref(false)
const getData = () => {
    loading.value = true
    apiIndex()
        .then((res: any) => {
            workbenchData.overview = res.overview
            workbenchData.menu = res.menu

            const dates = res.trend?.date ?? []
            const [userSeries] = res.trend?.series ?? []

            workbenchData.userOption.xAxis.data = dates

            // 图例名称跟随后端配置
            workbenchData.userOption.legend.data = [userSeries?.name ?? '新增用户']
            workbenchData.userOption.series[0].name = userSeries?.name ?? '新增用户'
            workbenchData.userOption.series[0].data = userSeries?.data ?? []
        })
        .catch((err: any) => {
            throw err
        })
        .finally(() => {
            loading.value = false
        })
}

const updateColor = () => {
    workbenchData.userOption.series[0].color = settingStore.theme
    workbenchData.userOption.series[0].lineStyle.color = settingStore.theme
    workbenchData.userOption.series[0].areaStyle.color.colorStops = [
        {
            offset: 0,
            color: settingStore.theme
        },
        {
            offset: 1,
            color: settingStore.theme
        }
    ]

    userChart.value?.clear()
    userChart.value?.setOption(workbenchData.userOption)
}

onMounted(() => {
    getData()
})
</script>

<style lang="scss" scoped></style>
