<template>
    <el-dropdown class="px-2" @command="handleCommand">
        <div class="flex items-center">
            <el-avatar :size="34" :src="userInfo.avatar_desc || userInfo.avatar" />
            <div class="ml-3 mr-1">{{ userInfo.username }}</div>
            <icon name="el-icon-ArrowDown" />
        </div>

        <template #dropdown>
            <el-dropdown-menu>
                <el-dropdown-item command="setting">个人设置</el-dropdown-item>
                <el-dropdown-item command="cache">清除缓存</el-dropdown-item>
                <el-dropdown-item command="logout">退出登录</el-dropdown-item>
            </el-dropdown-menu>
        </template>
    </el-dropdown>
    <user-setting-dialog ref="settingDialogRef" />
</template>

<script setup lang="ts">
import { apiIndexClear } from '@/api/index'
import useUserStore from '@/stores/modules/user'
import feedback from '@/utils/feedback'

const userStore = useUserStore()
const settingDialogRef = ref<{ open: () => void }>()

const userInfo = computed(() => userStore.userInfo)

const handleCommand = async (command: string) => {
    switch (command) {
        case 'setting':
            settingDialogRef.value?.open()
            break
        case 'logout':
            await feedback.confirm('确定退出登录吗？')
            userStore.logout()
            break
        case 'cache':
            // 清理缓存
            await feedback.confirm('确认清除系统缓存？')
            await apiIndexClear()
            window.location.reload()
            break
    }
}
</script>
