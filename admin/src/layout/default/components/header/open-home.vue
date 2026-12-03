<template>
    <!-- 站点首页即根路径 /，新标签打开；不拼 /www/ 之类的端目录，也不走对外域名 -->
    <a
        class="open-home h-full cursor-pointer flex items-center px-2"
        href="/"
        target="_blank"
        rel="noopener noreferrer"
    >
        <icon name="local-icon-shouye" :size="18" />
    </a>
</template>
