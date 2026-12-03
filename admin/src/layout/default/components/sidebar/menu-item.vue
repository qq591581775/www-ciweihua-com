<template>
    <template v-if="!route.meta?.hidden">
        <app-link v-if="!hasShowChild" :to="queryStr ? `${routePath}?${queryStr}` : routePath">
            <el-menu-item
                :index="routePath"
                :class="{ 'is-top-level': level === 1 }"
            >
                <icon
                    class="menu-item-icon"
                    :size="16"
                    v-if="level === 1 && routeMeta?.icon"
                    :name="routeMeta?.icon"
                />
                <template #title>
                    <span>{{ routeMeta?.title }}</span>
                </template>
            </el-menu-item>
        </app-link>
        <el-sub-menu
            v-else
            :index="subMenuIndex"
            :popper-class="popperClass"
            :class="{ 'is-top-level': level === 1 }"
        >
            <template #title>
                <icon
                    class="menu-item-icon"
                    :size="16"
                    v-if="level === 1 && routeMeta?.icon"
                    :name="routeMeta?.icon"
                />
                <span>{{ routeMeta?.title }}</span>
            </template>
            <menu-item
                v-for="item in route?.children"
                :key="resolvePath(item.path)"
                :route="item"
                :route-path="resolvePath(item.path)"
                :popper-class="popperClass"
                :level="level + 1"
            />
        </el-sub-menu>
    </template>
</template>

<script lang="ts" setup>
import type { RouteRecordRaw } from 'vue-router'

import { getNormalPath, objectToQuery } from '@/utils/util'
import { isExternal } from '@/utils/validate'

interface Props {
    route: RouteRecordRaw
    routePath: string
    popperClass: string
    level?: number
}

const props = withDefaults(defineProps<Props>(), {
    level: 1
})

const hasShowChild = computed(() => {
    const children: RouteRecordRaw[] = props.route.children ?? []
    return !!children.filter((item) => !item.meta?.hidden).length
})

const routeMeta = computed(() => {
    return props.route.meta
})

// 目录节点索引：用菜单 id 保证唯一，避免嵌套目录路径相同时展开状态串连
const subMenuIndex = computed(() => `menu-${props.route.meta?.id}`)

const resolvePath = (path: string) => {
    if (isExternal(path)) {
        return path
    }
    const newPath = getNormalPath(`${props.routePath}/${path}`)
    return newPath
}
const queryStr = computed<string>(() => {
    const query = props.route.meta?.query as string
    try {
        const queryObj = JSON.parse(query)
        return objectToQuery(queryObj)
    } catch (error) {
        // console.log(error)

        return query
    }
})
</script>
<style lang="scss" scoped>
.el-menu-item,
.el-sub-menu__title {
    .menu-item-icon {
        margin-right: 8px;
        width: var(--el-menu-icon-width);
        text-align: center;
        vertical-align: middle;
    }
}
</style>
