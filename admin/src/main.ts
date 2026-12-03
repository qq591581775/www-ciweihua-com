import './permission'
import './assets/styles/index.scss'
import 'virtual:svg-icons-register'
// feedback.ts 里 ElMessage / ElMessageBox / ElNotification / ElLoading 是命令式调用，
// 模板按需注入覆盖不到，样式必须在这里显式引入
import 'element-plus/es/components/message-box/style/css'
import 'element-plus/es/components/message/style/css'
import 'element-plus/es/components/notification/style/css'
import 'element-plus/es/components/loading/style/css'
import 'element-plus/es/components/dialog/style/css'

import { createApp } from 'vue'

import { registerElementPlusIcons } from '@/components/icon'
import perms from '@/directives/perms'
import router from '@/router'
import { registerRouteGuard } from '@/router/guard'
import store from '@/stores'

import App from './App.vue'

const app = createApp(App)

// 初始化顺序与原自动扫描一致：pinia → 路由守卫 → router → 图标 → 指令
app.use(store)
registerRouteGuard(router)
app.use(router)
registerElementPlusIcons(app)
app.directive('perms', perms)

app.mount('#app')
