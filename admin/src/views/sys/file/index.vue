<template>
    <div class="material-index">
        <el-card
            class="!border-none relative"
            shadow="never"
            :class="{ 'table-fullscreen': appStore.mainFullscreen }"
        >
            <!-- 工具栏定位在选项卡那一行最右：卡片相对定位 + 工具栏绝对定位右上，tabs header 右侧留白避让。
                 非表格页无表格专属按钮（列设置/导出/密度/快捷搜索），show-table-tools 必须用 : 绑定为布尔 false -->
            <list-toolbar :show-table-tools="false" class="material-toolbar" @refresh="reloadKey++" />
            <el-tabs v-model="activeTab" class="material-tabs">
                <el-tab-pane
                    v-for="item in tabsMap"
                    :label="item.name"
                    :name="item.type"
                    :index="item.type"
                    :key="item.type"
                    lazy
                >
                    <material
                        :key="`${item.type}_${reloadKey}`"
                        :type="item.type"
                        mode="page"
                        file-size="120px"
                        :limit="-1"
                        :page-size="20"
                    />
                </el-tab-pane>
            </el-tabs>
        </el-card>
    </div>
</template>

<script lang="ts" setup name="material">
// 必须显式导入：文件名撞上 components/material 的自动导入名后，unplugin-vue-components
// 会跳过注入（它不给组件自己），<material> 退化成运行时解析 ⇒ 解析成页面自己 ⇒ 无限递归
import Material from '@/components/material/index.vue'
import useAppStore from '@/stores/modules/app'

// 素材页卡片全屏状态（list-toolbar 全屏按钮切换，作用于本页卡片）
const appStore = useAppStore()

const tabsMap = [
    {
        type: 'image',
        name: '图片'
    },
    {
        type: 'video',
        name: '视频'
    },
    {
        type: 'file',
        name: '文件'
    }
]
const activeTab = ref('image')

// 三个页签都是 lazy + keep-alive 之外的实例，存储域名变了要让它们重取列表
const reloadKey = ref(0)
</script>

<style lang="scss" scoped>
.material-index {
    min-width: 700px;
    // 工具栏绝对定位在选项卡那一行最右（父卡片 relative）
    .material-toolbar {
        position: absolute;
        top: 8px;
        right: 16px;
        z-index: 2;
    }
    // tabs header 右侧留白，给工具栏避让
    .material-tabs {
        :deep(.el-tabs__header) {
            padding-right: 220px;
        }
    }
    :deep(.el-tabs) {
        height: calc(100vh - 180px);
        display: flex;
        .el-tabs__header {
            margin-bottom: 0 !important;
        }
        .el-tabs__content,
        .el-tab-pane {
            min-height: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
    }
}
</style>
