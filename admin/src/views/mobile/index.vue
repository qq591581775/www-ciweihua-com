<template>
    <system-config />
</template>

<script lang="ts" setup name="mobileConfig">
// 「移动端」终端目前与网页端共用同一套站点配置，
// 这里只做一个薄包装，让菜单地址 mobile 能直接落在一个真实页面上，
// 不必再靠路由映射把两个地址指到同一个组件。
import SystemConfig from '@/views/sys/config/index.vue'
</script>
