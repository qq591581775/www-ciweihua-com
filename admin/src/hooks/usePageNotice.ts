// 列表页「温馨提示」显隐共享状态：按当前路由路径分键，page-notice 与 list-toolbar 共用。
// 同一路由内组件共享一个响应式 ref（module-level 单例），改一处（list-toolbar 切换图标）所有实例立即联动；
// localStorage 负责跨会话记忆，主题设置全局默认（cookie）负责首次进入时的初值。
import { ref, type Ref } from 'vue'
import { noticeStoreKey } from '@/config/storageKeys'
import { useDefaultShowNotice } from '@/utils/cookie'

interface NoticeState {
    visible: Ref<boolean>
    setVisible: (val: boolean) => void
    toggle: () => void
}

// 每个路由路径一份状态，避免不同页面切换时串扰
const states = new Map<string, NoticeState>()

function createState(path: string): NoticeState {
    const visibleStoreKey = noticeStoreKey(path, 'notice-visible')

    // 本页手动记忆过优先，否则跟随主题设置全局默认（cookie 记录，默认隐藏）
    const visible = ref(
        localStorage.getItem(visibleStoreKey) !== null
            ? localStorage.getItem(visibleStoreKey) === '1'
            : useDefaultShowNotice().value
    )
    // 主题设置切换全局默认时，若本页未手动记忆过则联动当前页
    watch(useDefaultShowNotice(), (val) => {
        if (localStorage.getItem(visibleStoreKey) === null) {
            visible.value = val
        }
    })

    const setVisible = (val: boolean) => {
        visible.value = val
        localStorage.setItem(visibleStoreKey, val ? '1' : '0')
    }

    return {
        visible,
        setVisible,
        toggle: () => setVisible(!visible.value)
    }
}

/**
 * 获取当前路由路径对应的温馨提示显隐状态（懒创建，按路径缓存）
 *
 * @param path 当前路由路径（通常传 route.path）
 * @return NoticeState
 */
export function usePageNotice(path: string): NoticeState {
    if (!states.has(path)) {
        states.set(path, createState(path))
    }
    return states.get(path)!
}
