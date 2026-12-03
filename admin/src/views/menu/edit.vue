<template>
    <div class="edit-popup">
        <popup
            ref="popupRef"
            :title="popupTitle"
            :async="true"
            width="550px"
            @confirm="handleSubmit"
            @close="handleClose"
        >
            <el-form ref="formRef" :model="formData" label-width="80px" :rules="formRules">
                <el-form-item label="菜单类型" prop="type" required>
                    <!-- 取值与文案来自后端 AdminMenuTypeEnum；下面的 v-if 分支仍用 MenuEnum 常量 -->
                    <el-radio-group v-model="formData.type">
                        <el-radio v-for="item in typeOptions" :key="item.value" :value="item.value">
                            {{ item.label }}
                        </el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="父级菜单" prop="pid">
                    <el-tree-select
                        class="flex-1"
                        v-model="formData.pid"
                        :data="menuOptions"
                        clearable
                        node-key="id"
                        :props="{
                            label: 'name'
                        }"
                        :default-expand-all="true"
                        placeholder="请选择父级菜单"
                        check-strictly
                    />
                </el-form-item>
                <el-form-item label="菜单名称" prop="name">
                    <el-input v-model="formData.name" placeholder="请输入菜单名称" clearable />
                </el-form-item>
                <el-form-item
                    v-if="formData.type != MenuEnum.BUTTON && formData.pid == 0"
                    label="菜单图标"
                    prop="icon"
                >
                    <div class="flex-1">
                        <icon-picker v-model="formData.icon" />
                        <div class="form-tips">仅一级菜单显示图标，其他层级不显示</div>
                    </div>
                </el-form-item>

                <el-form-item
                    v-if="formData.type != MenuEnum.CATALOGUE"
                    label="权限地址"
                    prop="url"
                >
                    <div class="flex-1">
                        <el-input v-model="formData.url" placeholder="如 admin.menu/lists" clearable />
                        <div class="form-tips">
                            后端按它验权，格式为「域.控制器/动作」；前端也按控制器名推导路由与页面，请谨慎修改
                        </div>
                    </div>
                </el-form-item>
                <el-form-item v-if="formData.type == MenuEnum.MENU" label="温馨提示" prop="notice">
                    <div>
                        <div class="flex-1">
                            <el-input
                                v-model="formData.notice"
                                type="textarea"
                                :rows="4"
                                maxlength="1000"
                                show-word-limit
                                placeholder="留空则页面不显示提示条；一行一条"
                            />
                        </div>
                        <div class="form-tips">
                            填了才在该页面顶部显示「温馨提示」，一行一条（页面按换行拆条）；内容按纯文本渲染，写
                            HTML 不会生效。改完需重新登录或刷新页面才生效。
                        </div>
                    </div>
                </el-form-item>
                <el-form-item
                    v-if="formData.type != MenuEnum.BUTTON"
                    label="状态"
                    prop="is_show"
                    required
                >
                    <div>
                        <el-radio-group v-model="formData.is_show">
                            <el-radio :value="1">显示</el-radio>
                            <el-radio :value="0">隐藏</el-radio>
                        </el-radio-group>
                        <div class="form-tips">
                            选择隐藏则路由将不会出现在侧边栏，但仍然可以访问
                        </div>
                    </div>
                </el-form-item>
                <el-form-item label="菜单排序" prop="sort">
                    <div>
                        <el-input-number v-model="formData.sort" :min="0" :max="9999" />
                        <div class="form-tips">默认 0；同一排序下按 ID 升序排列</div>
                    </div>
                </el-form-item>
            </el-form>
        </popup>
    </div>
</template>
<script lang="ts" setup>
import type { FormInstance } from 'element-plus'

import { apiMenuAdd, apiMenuDetail, apiMenuEdit, apiMenuLists, apiMenuOptions } from '@/api/admin/menu'
import Popup from '@/components/popup/index.vue'
import { MenuEnum } from '@/enums/appEnums'
import { arrayToTree, treeToArray } from '@/utils/util'

const emit = defineEmits(['success', 'close'])
const formRef = shallowRef<FormInstance>()
const popupRef = shallowRef<InstanceType<typeof Popup>>()
const mode = ref('add')
// 菜单类型选项来自后端枚举字典（AdminMenuTypeEnum）
const typeOptions = ref<{ value: string; label: string; color: string }[]>([])
const getOptions = async () => {
    const data = await apiMenuOptions()
    typeOptions.value = data?.type || []
}
getOptions()
const popupTitle = computed(() => {
    return mode.value == 'edit' ? '编辑菜单' : '新增菜单'
})

const formData = reactive({
    id: '',
    //父级id
    pid: 0,
    //类型
    type: MenuEnum.CATALOGUE,
    //图标
    icon: '',
    //名称
    name: '',
    //排序号
    sort: 0,
    //权限地址（后端验权 + 前端推导路由）
    url: '',
    //页面温馨提示，空=不显示，一行一条
    notice: '',
    //是否显示 0=隐藏，1=显示
    is_show: 1
})

const formRules = {
    pid: [
        {
            required: true,
            message: '请选择父级菜单',
            trigger: ['blur', 'change']
        }
    ],
    name: [
        {
            required: true,
            message: '请输入菜单名称',
            trigger: 'blur'
        }
    ]
}
const menuOptions = ref<any[]>([])

const getMenu = async () => {
    const data: any = await apiMenuLists({ page_type: 0 })
    const menu: any = { id: 0, name: '顶级', children: [] }
    menu.children = arrayToTree(
        treeToArray(data.lists).filter((item) => item.type != MenuEnum.BUTTON)
    )
    menuOptions.value.push(menu)
}

const handleSubmit = async () => {
    await formRef.value?.validate()
    // 仅一级菜单保留图标，避免历史数据或接口调用给下级菜单塞图标
    if (formData.pid != 0) {
        formData.icon = ''
    }
    mode.value == 'edit' ? await apiMenuEdit(formData) : await apiMenuAdd(formData)
    popupRef.value?.close()
    emit('success')
}

const open = (type = 'add') => {
    mode.value = type
    popupRef.value?.open()
}

const setFormData = (data: Record<string, unknown>) => {
    for (const key in formData) {
        if (data[key] != null && data[key] != undefined) {
            ;(formData as Record<string, unknown>)[key] = data[key]
        }
    }
}

const getDetail = async (row: Record<string, unknown>) => {
    const data = await apiMenuDetail({
        id: row.id
    })
    setFormData(data)
}

const handleClose = () => {
    emit('close')
}

getMenu()

defineExpose({
    open,
    setFormData,
    getDetail
})
</script>
