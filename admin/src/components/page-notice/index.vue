<!-- 温馨提示区域：可复用的列表页顶部提示块。
     用法：<page-notice />，不传参数时自动读取当前路由 route.meta.notice。
     notice 为多行文本（一行一条），留空整块不渲染；展开态按当前路由路径自动持久化，
     整块显隐由 usePageNotice 共享状态控制，无需外部传 store-key / visible。 -->
<template>
    <el-card v-if="state.visible.value && noticeLines.length" class="!border-none mb-3" shadow="never">
        <el-alert class="user-sub-notice" type="info" :closable="false" show-icon>
            <!-- 全部内容都留在 title 槽内：收起只露第一条，展开显示全部行，字号/颜色/布局全程一致，不会因切换槽位而变样式 -->
            <template #title>
                <div class="user-sub-notice-head">
                    <span class="user-sub-notice-label">温馨提示：</span>
                    <div class="user-sub-notice-body">
                        <span
                            class="user-sub-notice-brief"
                            :class="{ 'user-sub-notice-brief--expand': noticeExpanded }"
                        >
                            {{ noticeLines[0] }}
                        </span>
                        <!-- 展开时从第二条起逐行列出，仍在 title 槽内，与第一行内容左对齐 -->
                        <template v-if="noticeExpanded">
                            <div
                                v-for="(line, index) in noticeLines.slice(1)"
                                :key="index"
                                class="user-sub-notice-line"
                            >
                                {{ line }}
                            </div>
                        </template>
                    </div>
                    <a
                        class="user-sub-notice-toggle"
                        href="#"
                        @click.prevent="noticeExpanded = !noticeExpanded"
                    >
                        {{ noticeExpanded ? '收起' : '展开' }}
                        <icon :name="noticeExpanded ? 'el-icon-ArrowUp' : 'el-icon-ArrowDown'" :size="12" />
                    </a>
                </div>
            </template>
        </el-alert>
    </el-card>
</template>

<script setup lang="ts" name="PageNotice">
import { noticeStoreKey } from '@/config/storageKeys'
import { usePageNotice } from '@/hooks/usePageNotice'

interface Props {
    // 提示内容：多行文本（一行一条），留空自动取 route.meta.notice；两者都空则整块不渲染
    notice?: string
}

const props = withDefaults(defineProps<Props>(), {
    notice: ''
})

const route = useRoute()
// 与 list-toolbar 共享的显隐状态（按路由路径分键）
const state = usePageNotice(route.path)

// 展开态按当前路由路径分键持久化
const storeKey = noticeStoreKey(route.path)
const noticeExpanded = ref('1' === localStorage.getItem(storeKey))
watch(noticeExpanded, (val) => localStorage.setItem(storeKey, val ? '1' : '0'))

// 提示内容拆行（去空行）：页面显式传入优先，否则回退到路由 meta 的 notice
const noticeLines = computed(() =>
    String(props.notice || route.meta.notice || '')
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '')
)
</script>

<style lang="scss" scoped></style>
