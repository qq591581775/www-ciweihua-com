<template>
    <div class="login">
        <div class="grid-lines"></div>

        <div class="stage">
            <div class="console" :class="{ 'is-solo': !config.login_image }">
                <div class="console-head">
                    <span class="mark">M</span>
                    <div class="who">
                        <strong>平台控制台</strong>
                        <span>Movesay Admin Console</span>
                    </div>
                    <span class="env">生产环境</span>
                </div>

                <div class="console-body">
                    <!-- 左侧沿用后台「登录图」配置，站点没配图时整列收起 -->
                    <div v-if="config.login_image" class="pane">
                        <image-contain :src="config.login_image" :width="330" height="100%" />
                    </div>

                    <div class="form-col">
                        <div class="title">管理员登录</div>
                        <p class="hint">
                            管理官网内容、用户与系统配置，仅平台管理员可进入。
                        </p>

                        <el-form ref="formRef" :model="formData" size="large" :rules="rules">
                            <el-form-item prop="account">
                                <el-input
                                    v-model="formData.account"
                                    placeholder="用户名 / 手机号 / 邮箱"
                                    @keyup.enter="handleEnter"
                                >
                                    <template #prefix>
                                        <icon name="el-icon-User" size="15" />
                                    </template>
                                </el-input>
                            </el-form-item>
                            <el-form-item prop="password">
                                <el-input
                                    ref="passwordRef"
                                    v-model="formData.password"
                                    show-password
                                    placeholder="请输入密码"
                                    @keyup.enter="handleLogin"
                                >
                                    <template #prefix>
                                        <icon name="el-icon-Lock" size="15" />
                                    </template>
                                </el-input>
                            </el-form-item>
                        </el-form>

                        <div class="row-between">
                            <el-checkbox v-model="remAccount" label="记住账号" />
                            <span class="tip">连续失败 5 次锁定 15 分钟</span>
                        </div>

                        <!-- 可选的前端人机校验：默认关闭，设置 VITE_APP_LOGIN_SLIDE_VERIFY=true 启用。
                             纯前端校验不替代服务端验证码，仅作防误触/脚本直连的轻量门槛 -->
                        <slide-verify
                            v-if="needSlideVerify"
                            class="verify"
                            @success="onVerifySuccess"
                            @refresh="verified = false"
                        />

                        <el-button
                            type="primary"
                            size="large"
                            class="submit"
                            :loading="isLock"
                            @click="lockLogin"
                        >
                            进入控制台
                        </el-button>

                        <div class="meta-line">
                            <span>接口 /adminapi</span>
                            <span>操作全量留痕</span>
                        </div>
                    </div>
                </div>
            </div>

            <layout-footer />
        </div>
    </div>
</template>

<script lang="ts" setup>
import type { FormInstance, InputInstance } from 'element-plus'
import { computed, onMounted, reactive, ref, shallowRef } from 'vue'

import { ACCOUNT_KEY } from '@/enums/cacheEnums'
import { PageEnum } from '@/enums/pageEnum'
import { useLockFn } from '@/hooks/useLockFn'
import LayoutFooter from '@/layout/components/footer.vue'
import useAppStore from '@/stores/modules/app'
import useUserStore from '@/stores/modules/user'
import cache from '@/utils/cache'
import feedback from '@/utils/feedback'

// 滑块验证开关：默认关闭，不影响现有登录契约；后端将来提供验证码接口时可在此对接
const needSlideVerify = import.meta.env.VITE_APP_LOGIN_SLIDE_VERIFY === 'true'
const verified = ref(false)
const onVerifySuccess = () => {
    verified.value = true
}

const passwordRef = shallowRef<InputInstance>()
const formRef = shallowRef<FormInstance>()
const appStore = useAppStore()
const userStore = useUserStore()
const route = useRoute()
const router = useRouter()
const remAccount = ref(false)
const config = computed(() => appStore.config)
const formData = reactive({
    account: '',
    password: ''
})
const rules = {
    account: [
        {
            required: true,
            message: '请输入用户名/手机号/邮箱',
            trigger: ['blur']
        }
    ],
    password: [
        {
            required: true,
            message: '请输入密码',
            trigger: ['blur']
        }
    ]
}
const handleEnter = () => {
    if (!formData.password) {
        return passwordRef.value?.focus()
    }
    handleLogin()
}
const handleLogin = async () => {
    if (needSlideVerify && !verified.value) {
        feedback.msgWarning('请先完成安全验证')
        return
    }
    await formRef.value?.validate()
    cache.set(ACCOUNT_KEY, {
        remember: remAccount.value,
        account: remAccount.value ? formData.account : ''
    })
    await userStore.login(formData)
    const {
        query: { redirect }
    } = route
    const path = typeof redirect === 'string' ? redirect : PageEnum.INDEX
    router.push(path)
}
const { isLock, lockFn: lockLogin } = useLockFn(handleLogin)

onMounted(() => {
    const value = cache.get(ACCOUNT_KEY)
    if (value?.remember) {
        remAccount.value = value.remember
        formData.account = value.account
    }
})
</script>

<style lang="scss" scoped>
/* 平台后台走「指挥台」身份：冷灰底 + 白卡 + 石墨顶条 + 等宽小字，彩色只留给业务状态。
   与 8 个业务端拉开距离的是这层中性冷灰，而不是再挑一个蓝；底色必须是浅的，
   整屏压黑看久了很累。 */
.login {
    position: relative;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    background:
        radial-gradient(900px 460px at 12% -10%, rgba(31, 42, 55, 0.08) 0%, transparent 60%),
        radial-gradient(760px 440px at 94% 106%, rgba(31, 42, 55, 0.07) 0%, transparent 58%),
        #eef2f6;
    overflow: hidden;

    .grid-lines {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(31, 42, 55, 0.06) 1px, transparent 1px),
            linear-gradient(90deg, rgba(31, 42, 55, 0.06) 1px, transparent 1px);
        background-size: 44px 44px;
        mask-image: radial-gradient(circle at 50% 38%, #000 0%, transparent 74%);
        pointer-events: none;
    }

    .stage {
        position: relative;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 32px 20px;
    }

    .console {
        width: 100%;
        max-width: 880px;
        background: var(--color-white);
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e3e9ef;
        box-shadow: 0 24px 56px rgba(31, 42, 55, 0.14);

        /* 没配登录图时不该留一张 880px 的宽卡 */
        &.is-solo {
            max-width: 460px;
        }
    }

    .console-head {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 14px 22px;
        background: #1f2a37;
        color: #fff;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);

        .mark {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 14px;
            font-weight: 600;
        }

        .who {
            display: flex;
            flex-direction: column;
            line-height: 1.3;

            strong {
                font-size: 13px;
                letter-spacing: 1px;
            }

            span {
                font-size: 10px;
                color: rgba(255, 255, 255, 0.5);
                letter-spacing: 0.6px;
            }
        }

        .env {
            margin-left: auto;
            padding: 3px 8px;
            border-radius: 3px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            font-size: 10px;
            font-family: 'SF Mono', Menlo, monospace;
            color: rgba(255, 255, 255, 0.75);
        }
    }

    .console-body {
        display: flex;
        min-height: 400px;
    }

    .pane {
        flex: none;
        width: 330px;
        border-right: 1px solid var(--console-grid-line);
        background: #f7f9fb;
        overflow: hidden;
    }

    .form-col {
        flex: 1;
        min-width: 0;
        padding: 30px 34px 26px;

        .title {
            font-size: 20px;
            font-weight: 600;
            color: var(--el-text-color-primary);
        }

        .hint {
            margin: 8px 0 22px;
            font-size: 12px;
            line-height: 1.75;
            color: var(--el-text-color-secondary);
        }

        .row-between {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;

            .tip {
                font-size: 11px;
                color: var(--el-text-color-secondary);
            }
        }

        .verify {
            margin-bottom: 14px;
        }

        .submit {
            width: 100%;
            height: 44px;
            font-size: 15px;
            letter-spacing: 2px;
        }

        .meta-line {
            display: flex;
            gap: 14px;
            margin-top: 16px;
            padding-top: 12px;
            border-top: 1px dashed var(--console-grid-line);
            font-family: 'SF Mono', Menlo, monospace;
            font-size: 10px;
            color: var(--el-text-color-secondary);
        }
    }
}

@media (max-width: 760px) {
    .login {
        .pane {
            display: none;
        }

        .form-col {
            padding: 24px 20px 20px;
        }
    }
}
</style>
