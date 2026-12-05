<!-- 系统设置：site / admin / web / wap / file 五组配置，按 5 个选项卡分卡设置 -->
<template>
    <div class="system-config">
        <el-form
            ref="formRef"
            :rules="rules"
            class="ls-form"
            :model="formData"
            label-width="120px"
            scroll-to-error
        >
            <el-card shadow="never" class="!border-none relative" :class="{ 'table-fullscreen': appStore.mainFullscreen }">
                <!-- 工具栏定位在选项卡那一行最右：卡片相对定位 + 工具栏绝对定位右上，tabs header 右侧留白避让。
                     非表格页无表格专属按钮（列设置/导出/密度/快捷搜索），show-table-tools 必须用 : 绑定为布尔 false -->
                <list-toolbar :show-table-tools="false" class="config-toolbar" @refresh="getData" />
                <el-tabs v-model="activeTab" class="config-tabs">
                    <el-tab-pane v-for="tab in TABS" :key="tab.name" :label="tab.label" :name="tab.name" lazy>
                        <!-- 基础配置：site 组 -->
                        <template v-if="'site' === tab.name">
                            <el-form-item label="网站名称" prop="name">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.name"
                                        placeholder="请输入网站名称"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="系统版本号" prop="version">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.version"
                                        placeholder="请输入系统版本号"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="站点标题" prop="title">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.title"
                                        placeholder="请输入站点标题"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="站点LOGO" prop="logo">
                                <div>
                                    <material-picker v-model="formData.logo" :limit="1" />
                                    <div class="form-tips">建议尺寸：120*28px，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="站点图标" prop="favicon">
                                <div>
                                    <material-picker v-model="formData.favicon" :limit="1" />
                                    <div class="form-tips">建议尺寸：100*100像素，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="站点对外地址" prop="url">
                                <div class="w-80">
                                    <el-input v-model.trim="formData.url" placeholder="请输入站点对外地址" />
                                </div>
                            </el-form-item>
                            <el-form-item label="站点开关" prop="site_open">
                                <el-switch
                                    v-model="formData.site_open"
                                    :active-value="1"
                                    :inactive-value="0"
                                    active-text="开启"
                                    inactive-text="关闭"
                                />
                            </el-form-item>
                            <el-form-item label="站点描述" prop="desc">
                                <div class="w-80">
                                    <el-input v-model.trim="formData.desc" placeholder="请输入站点描述" />
                                </div>
                            </el-form-item>
                            <el-form-item label="站点关键词" prop="keywords">
                                <div class="w-80">
                                    <el-input v-model.trim="formData.keywords" placeholder="请输入站点关键词" />
                                </div>
                            </el-form-item>
                            <el-form-item label="唯一标识" prop="unique_identification">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.unique_identification"
                                        placeholder="请输入唯一标识"
                                        maxlength="100"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="后台token配置" prop="admin_token">
                                <div class="w-80">
                                    <el-input v-model="formData.admin_token_text" placeholder="请输入后台token配置" />
                                </div>
                            </el-form-item>
                            <el-form-item label="用户token配置" prop="user_token">
                                <div class="w-80">
                                    <el-input v-model="formData.user_token_text" placeholder="请输入用户token配置" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-QQ群" prop="default_image_qq_group">
                                <div>
                                    <material-picker v-model="formData.default_image_qq_group" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-客服" prop="default_image_customer_service">
                                <div>
                                    <material-picker v-model="formData.default_image_customer_service" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单管理员" prop="default_image_menu_admin">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_admin" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单角色" prop="default_image_menu_role">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_role" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单部门" prop="default_image_menu_dept">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_dept" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单字典" prop="default_image_menu_dict">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_dict" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单权限" prop="default_image_menu_auth">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_auth" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单站点" prop="default_image_menu_web">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_web" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-菜单文件" prop="default_image_menu_file">
                                <div>
                                    <material-picker v-model="formData.default_image_menu_file" :limit="1" />
                                </div>
                            </el-form-item>
                        </template>

                        <!-- 平台配置：admin 组 -->
                        <template v-else-if="'admin' === tab.name">
                            <el-form-item label="后台标题" prop="admin_title">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.admin_title"
                                        placeholder="请输入后台标题"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="平台后台LOGO" prop="admin_logo">
                                <div>
                                    <material-picker v-model="formData.admin_logo" :limit="1" />
                                    <div class="form-tips">建议尺寸：120*28px，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="平台后台图标" prop="admin_favicon">
                                <div>
                                    <material-picker v-model="formData.admin_favicon" :limit="1" />
                                    <div class="form-tips">建议尺寸：100*100像素，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="平台后台登录图" prop="admin_login_image">
                                <div>
                                    <material-picker v-model="formData.admin_login_image" :limit="1" />
                                </div>
                            </el-form-item>
                            <el-form-item label="默认图片-管理员头像" prop="default_image_admin_avatar">
                                <div>
                                    <material-picker v-model="formData.default_image_admin_avatar" :limit="1" />
                                </div>
                            </el-form-item>
                        </template>

                        <!-- web配置：web 组 -->
                        <template v-else-if="'web' === tab.name">
                            <el-form-item label="网站名称" prop="web_name">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.web_name"
                                        placeholder="请输入网站名称"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="网页端图标" prop="web_favicon">
                                <div>
                                    <material-picker v-model="formData.web_favicon" :limit="1" />
                                    <div class="form-tips">建议尺寸：100*100像素，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="网页端LOGO" prop="web_logo">
                                <div>
                                    <material-picker v-model="formData.web_logo" :limit="1" />
                                    <div class="form-tips">建议尺寸：120*28px，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="网站标题" prop="web_title">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.web_title"
                                        placeholder="请输入网页端网站标题"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                        </template>

                        <!-- wap配置：wap 组 -->
                        <template v-else-if="'wap' === tab.name">
                            <el-form-item label="手机端名称" prop="wap_name">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.wap_name"
                                        placeholder="请输入手机端名称"
                                        maxlength="30"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="手机端图标" prop="wap_favicon">
                                <div>
                                    <material-picker v-model="formData.wap_favicon" :limit="1" />
                                    <div class="form-tips">建议尺寸：100*100像素，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                            <el-form-item label="手机端LOGO" prop="wap_logo">
                                <div>
                                    <material-picker v-model="formData.wap_logo" :limit="1" />
                                    <div class="form-tips">建议尺寸：120*28px，支持jpg，jpeg，png格式</div>
                                </div>
                            </el-form-item>
                        </template>

                        <!-- 上传配置：file 组 -->
                        <template v-else-if="'file' === tab.name">
                            <el-form-item label="图片允许后缀" prop="file_image">
                                <div class="flex-1">
                                    <el-select
                                        v-model="formData.file_image"
                                        multiple
                                        filterable
                                        allow-create
                                        default-first-option
                                        placeholder="请输入或选择图片后缀"
                                        class="w-full"
                                    >
                                        <el-option
                                            v-for="ext in fileExtOptions"
                                            :key="ext"
                                            :label="ext"
                                            :value="ext"
                                        />
                                    </el-select>
                                </div>
                            </el-form-item>
                            <el-form-item label="视频允许后缀" prop="file_video">
                                <div class="flex-1">
                                    <el-select
                                        v-model="formData.file_video"
                                        multiple
                                        filterable
                                        allow-create
                                        default-first-option
                                        placeholder="请输入或选择视频后缀"
                                        class="w-full"
                                    >
                                        <el-option
                                            v-for="ext in fileExtOptions"
                                            :key="ext"
                                            :label="ext"
                                            :value="ext"
                                        />
                                    </el-select>
                                </div>
                            </el-form-item>
                            <el-form-item label="文件允许后缀" prop="file_file">
                                <div class="flex-1">
                                    <el-select
                                        v-model="formData.file_file"
                                        multiple
                                        filterable
                                        allow-create
                                        default-first-option
                                        placeholder="请输入或选择文件后缀"
                                        class="w-full"
                                    >
                                        <el-option
                                            v-for="ext in fileExtOptions"
                                            :key="ext"
                                            :label="ext"
                                            :value="ext"
                                        />
                                    </el-select>
                                </div>
                            </el-form-item>
                            <el-form-item label="图片大小限制(MB)" prop="file_image_size">
                                <el-input-number v-model="formData.file_image_size" :min="0" :max="1024" :precision="0" class="w-80" />
                                <span class="ml-2 text-xs text-gray-400">0 表示不限制</span>
                            </el-form-item>
                            <el-form-item label="视频大小限制(MB)" prop="file_video_size">
                                <el-input-number v-model="formData.file_video_size" :min="0" :max="1024" :precision="0" class="w-80" />
                                <span class="ml-2 text-xs text-gray-400">0 表示不限制</span>
                            </el-form-item>
                            <el-form-item label="文件大小限制(MB)" prop="file_file_size">
                                <el-input-number v-model="formData.file_file_size" :min="0" :max="1024" :precision="0" class="w-80" />
                                <span class="ml-2 text-xs text-gray-400">0 表示不限制</span>
                            </el-form-item>
                            <el-form-item label="存储方式" prop="storage_default">
                                <el-select v-model="formData.storage_default" class="w-80" placeholder="请选择存储方式">
                                    <el-option label="本地存储" value="local" />
                                    <el-option label="阿里云 OSS" value="aliyun" />
                                    <el-option label="腾讯云 COS" value="qcloud" />
                                    <el-option label="七牛云 Kodo" value="qiniu" />
                                    <el-option label="S3 兼容（AWS / 华为 OBS / MinIO / 又拍云）" value="s3" />
                                </el-select>
                                <div class="form-tips">与集成中心存储配置同步，切换后需在集成中心完善对应引擎密钥</div>
                            </el-form-item>
                            <el-divider content-position="left">缩略图</el-divider>
                            <el-form-item label="开启缩略图" prop="thumb_open">
                                <el-switch v-model="formData.thumb_open" :active-value="1" :inactive-value="0" active-text="开启" inactive-text="关闭" />
                            </el-form-item>
                            <template v-if="formData.thumb_open === 1">
                                <el-form-item label="缩略图宽度" prop="thumb_width">
                                    <el-input-number v-model="formData.thumb_width" :min="10" :max="4096" :precision="0" class="w-80" />
                                </el-form-item>
                                <el-form-item label="缩略图高度" prop="thumb_height">
                                    <el-input-number v-model="formData.thumb_height" :min="10" :max="4096" :precision="0" class="w-80" />
                                </el-form-item>
                                <el-form-item label="裁剪原图" prop="thumb_crop">
                                    <el-switch v-model="formData.thumb_crop" :active-value="1" :inactive-value="0" active-text="是" inactive-text="否" />
                                </el-form-item>
                            </template>
                            <el-divider content-position="left">水印</el-divider>
                            <el-form-item label="开启水印" prop="watermark_open">
                                <el-switch v-model="formData.watermark_open" :active-value="1" :inactive-value="0" active-text="开启" inactive-text="关闭" />
                            </el-form-item>
                            <template v-if="formData.watermark_open === 1">
                                <el-form-item label="水印类型" prop="watermark_type">
                                    <el-radio-group v-model="formData.watermark_type">
                                        <el-radio-button value="text">文字水印</el-radio-button>
                                        <el-radio-button value="image">图片水印</el-radio-button>
                                    </el-radio-group>
                                </el-form-item>
                                <el-form-item label="水印内容" prop="watermark_content">
                                    <template v-if="formData.watermark_type === 'text'">
                                        <el-input
                                            v-model.trim="formData.watermark_content"
                                            placeholder="请输入水印文字"
                                            maxlength="255"
                                            show-word-limit
                                            class="w-80"
                                        />
                                    </template>
                                    <template v-else>
                                        <material-picker v-model="formData.watermark_content" :limit="1" />
                                    </template>
                                </el-form-item>
                                <el-form-item label="水印位置" prop="watermark_position">
                                    <el-select v-model="formData.watermark_position" class="w-80" placeholder="请选择水印位置">
                                        <el-option label="左上" value="top_left" />
                                        <el-option label="中上" value="top_center" />
                                        <el-option label="右上" value="top_right" />
                                        <el-option label="左中" value="middle_left" />
                                        <el-option label="居中" value="middle_center" />
                                        <el-option label="右中" value="middle_right" />
                                        <el-option label="左下" value="bottom_left" />
                                        <el-option label="中下" value="bottom_center" />
                                        <el-option label="右下" value="bottom_right" />
                                    </el-select>
                                </el-form-item>
                                <el-form-item label="水印透明度(%)" prop="watermark_opacity">
                                    <el-input-number v-model="formData.watermark_opacity" :min="0" :max="100" :precision="0" class="w-80" />
                                </el-form-item>
                            </template>
                        </template>

                        <!-- 备案配置：beian 组 -->
                        <template v-else-if="'beian' === tab.name">
                            <el-form-item label="ICP备案号" prop="beian_icp">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.beian_icp"
                                        placeholder="请输入ICP备案号"
                                        maxlength="100"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="公安备案号" prop="beian_police">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.beian_police"
                                        placeholder="请输入公安备案号"
                                        maxlength="100"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="备案链接" prop="beian_icp_link">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.beian_icp_link"
                                        placeholder="请输入备案链接"
                                        maxlength="255"
                                    />
                                </div>
                            </el-form-item>
                            <el-form-item label="版权信息" prop="beian_copyright">
                                <div class="w-80">
                                    <el-input
                                        v-model.trim="formData.beian_copyright"
                                        placeholder="请输入版权信息"
                                        maxlength="255"
                                        show-word-limit
                                    />
                                </div>
                            </el-form-item>
                        </template>
                    </el-tab-pane>
                </el-tabs>
            </el-card>
        </el-form>

        <footer-btns v-perms="['config/setWebsite']">
            <el-button type="primary" @click="handleSubmit">保存</el-button>
        </footer-btns>
    </div>
</template>

<script lang="ts" setup name="systemConfig">
import type { FormInstance, FormRules } from 'element-plus'
import { useRoute } from 'vue-router'

import { apiWebSettingGet, apiWebSettingSet } from '@/api/sys/config'
import useAppStore from '@/stores/modules/app'
import feedback from '@/utils/feedback'

// 常见图片/视频/文件后缀，供上传配置选择
const fileExtOptions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'bmp', 'svg', 'mp4', 'avi', 'mov', 'wmv', 'mkv', 'flv', 'zip', 'rar', 'txt', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', '7z', 'gz']

// 系统设置表单数据（site / admin / web / wap / file 五组）
interface SystemConfig {
    // 基础配置（site 组）
    name: string
    version: string
    title: string
    logo: string
    favicon: string
    url: string
    site_open: number
    desc: string
    keywords: string
    unique_identification: string
    admin_token: Record<string, unknown>
    user_token: Record<string, unknown>
    default_image_admin_avatar: string
    default_image_qq_group: string
    default_image_customer_service: string
    default_image_menu_admin: string
    default_image_menu_role: string
    default_image_menu_dept: string
    default_image_menu_dict: string
    default_image_menu_auth: string
    default_image_menu_web: string
    default_image_menu_file: string
    // 平台配置（admin 组）
    admin_title: string
    admin_logo: string
    admin_favicon: string
    admin_login_image: string
    // web配置（web 组）
    web_name: string
    web_favicon: string
    web_logo: string
    web_title: string
    // wap配置（wap 组）
    wap_name: string
    wap_favicon: string
    wap_logo: string
    // 上传配置（file 组）
    file_image: string[]
    file_video: string[]
    file_file: string[]
    file_image_size: number
    file_video_size: number
    file_file_size: number
    // 备案配置（beian 组）
    beian_icp: string
    beian_police: string
    beian_icp_link: string
    beian_copyright: string
}

// JSON 字段的文本回显（token 存 JSON 对象，前端用字符串编辑再解析）
interface SystemConfigText {
    admin_token_text: string
    user_token_text: string
}

/**
 * 每张卡的 keys 是本次提交携带的字段，fields 是提交前要校验的字段
 *
 * 后端按请求里出现的键局部写入，所以哪张卡点保存就只存哪张卡，
 * 别的卡没填满也不会被这次提交挡住。
 */
const TABS: {
    name: string
    label: string
    keys: (keyof SystemConfig)[]
    fields: string[]
}[] = [
    {
        name: 'site',
        label: '基础配置',
        keys: [
            'name',
            'version',
            'title',
            'logo',
            'favicon',
            'url',
            'site_open',
            'desc',
            'keywords',
            'unique_identification',
            'admin_token',
            'user_token',
            'default_image_qq_group',
            'default_image_customer_service',
            'default_image_menu_admin',
            'default_image_menu_role',
            'default_image_menu_dept',
            'default_image_menu_dict',
            'default_image_menu_auth',
            'default_image_menu_web',
            'default_image_menu_file'
        ],
        fields: ['name', 'version', 'title', 'url']
    },
    {
        name: 'admin',
        label: '平台端',
        keys: ['admin_title', 'admin_logo', 'admin_favicon', 'admin_login_image', 'default_image_admin_avatar'],
        fields: ['admin_title', 'admin_logo', 'admin_favicon']
    },
    {
        name: 'web',
        label: '网页端',
        keys: ['web_name', 'web_favicon', 'web_logo', 'web_title'],
        fields: ['web_name', 'web_favicon', 'web_logo', 'web_title']
    },
    {
        name: 'wap',
        label: '移动端',
        keys: ['wap_name', 'wap_favicon', 'wap_logo'],
        fields: ['wap_name', 'wap_favicon', 'wap_logo']
    },
    {
        name: 'file',
        label: '上传配置',
        keys: [
            'file_image', 'file_video', 'file_file', 'file_image_size', 'file_video_size', 'file_file_size',
            'thumb_open', 'thumb_width', 'thumb_height', 'thumb_crop',
            'watermark_open', 'watermark_type', 'watermark_content', 'watermark_position', 'watermark_opacity',
            'storage_default'
        ],
        fields: [
            'file_image', 'file_video', 'file_file', 'file_image_size', 'file_video_size', 'file_file_size',
            'thumb_open', 'thumb_width', 'thumb_height', 'thumb_crop',
            'watermark_open', 'watermark_type', 'watermark_content', 'watermark_position', 'watermark_opacity',
            'storage_default'
        ]
    },
    {
        name: 'beian',
        label: '备案配置',
        keys: ['beian_icp', 'beian_police', 'beian_icp_link', 'beian_copyright'],
        fields: ['beian_icp', 'beian_police', 'beian_icp_link', 'beian_copyright']
    }
]

const formRef = ref<FormInstance>()
const appStore = useAppStore()
const route = useRoute()
const activeTab = ref<string>(route.path.endsWith('/app/mobile') ? 'wap' : 'site')

// 表单数据
const formData = reactive<SystemConfig & SystemConfigText>({
    // 基础配置（site 组）
    name: '',
    version: '',
    title: '',
    logo: '',
    favicon: '',
    url: '',
    site_open: 1,
    desc: '',
    keywords: '',
    unique_identification: '',
    admin_token: {},
    user_token: {},
    default_image_admin_avatar: '',
    default_image_qq_group: '',
    default_image_customer_service: '',
    default_image_menu_admin: '',
    default_image_menu_role: '',
    default_image_menu_dept: '',
    default_image_menu_dict: '',
    default_image_menu_auth: '',
    default_image_menu_web: '',
    default_image_menu_file: '',
    // 平台配置（admin 组）
    admin_title: '',
    admin_logo: '',
    admin_favicon: '',
    admin_login_image: '',
    // web配置（web 组）
    web_name: '',
    web_favicon: '',
    web_logo: '',
    web_title: '',
    // wap配置（wap 组）
    wap_name: '',
    wap_favicon: '',
    wap_logo: '',
    // 上传配置（file 组）
    file_image: [],
    file_video: [],
    file_file: [],
    file_image_size: 0,
    file_video_size: 0,
    file_file_size: 0,
    // 缩略图（file 组）
    thumb_open: 0,
    thumb_width: 200,
    thumb_height: 200,
    thumb_crop: 1,
    // 水印（file 组）
    watermark_open: 0,
    watermark_type: 'text',
    watermark_content: '',
    watermark_position: 'bottom_right',
    watermark_opacity: 30,
    // 存储方式（同步 storage.default）
    storage_default: 'local',
    // 备案配置（beian 组）
    beian_icp: '',
    beian_police: '',
    beian_icp_link: '',
    beian_copyright: '',
    // JSON 字段文本回显
    admin_token_text: '',
    user_token_text: ''
})

// 表单验证：必填只卡在当前卡内，格式与长度上限由后端校验器兜底
const rules = reactive<FormRules>({
    name: [{ required: true, message: '请输入网站名称', trigger: ['blur'] }],
    version: [{ required: true, message: '请输入系统版本号', trigger: ['blur'] }],
    title: [{ required: true, message: '请输入站点标题', trigger: ['blur'] }],
    url: [{ required: true, message: '请输入站点对外地址', trigger: ['blur'] }],
    admin_title: [{ required: true, message: '请输入后台标题', trigger: ['blur'] }],
    admin_logo: [{ required: true, message: '请选择平台后台LOGO', trigger: ['change'] }],
    admin_favicon: [{ required: true, message: '请选择平台后台图标', trigger: ['change'] }],
    web_name: [{ required: true, message: '请输入网站名称', trigger: ['blur'] }],
    web_favicon: [{ required: true, message: '请选择网页端图标', trigger: ['change'] }],
    web_logo: [{ required: true, message: '请选择网页端LOGO', trigger: ['change'] }],
    web_title: [{ required: true, message: '请输入网页端网站标题', trigger: ['blur'] }],
    wap_name: [{ required: true, message: '请输入手机端名称', trigger: ['blur'] }],
    wap_favicon: [{ required: true, message: '请选择手机端图标', trigger: ['change'] }],
    wap_logo: [{ required: true, message: '请选择手机端LOGO', trigger: ['change'] }],
    file_image: [{ required: true, message: '请选择图片允许后缀', trigger: ['change'] }],
    file_video: [{ required: true, message: '请选择视频允许后缀', trigger: ['change'] }],
    file_file: [{ required: true, message: '请选择文件允许后缀', trigger: ['change'] }]
})

// 获取系统设置数据
const getData = async () => {
    try {
        const data = await apiWebSettingGet()
        for (const key in formData) {
            if (key in data) {
                ;(formData as Record<string, unknown>)[key] = data[key]
            }
        }
        // JSON 字段从对象回显为文本，提交时再解析回对象
        formData.admin_token_text = JSON.stringify(formData.admin_token || {}, null, 2)
        formData.user_token_text = JSON.stringify(formData.user_token || {}, null, 2)
        // 上传后缀兜底为数组
        if (!Array.isArray(formData.file_image)) {
            formData.file_image = []
        }
        if (!Array.isArray(formData.file_video)) {
            formData.file_video = []
        }
        if (!Array.isArray(formData.file_file)) {
            formData.file_file = []
        }
        // 上传大小限制兜底为数字（单位 MB，0 表示不限制）
        formData.file_image_size = Number(formData.file_image_size) || 0
        formData.file_video_size = Number(formData.file_video_size) || 0
        formData.file_file_size = Number(formData.file_file_size) || 0
        // 缩略图兜底
        formData.thumb_open = Number(formData.thumb_open) || 0
        formData.thumb_width = Number(formData.thumb_width) || 200
        formData.thumb_height = Number(formData.thumb_height) || 200
        formData.thumb_crop = Number(formData.thumb_crop) || 1
        // 水印兜底
        formData.watermark_open = Number(formData.watermark_open) || 0
        formData.watermark_type = formData.watermark_type || 'text'
        formData.watermark_content = formData.watermark_content || ''
        formData.watermark_position = formData.watermark_position || 'bottom_right'
        formData.watermark_opacity = Number(formData.watermark_opacity) || 30
        // 存储方式兜底
        formData.storage_default = formData.storage_default || 'local'
    } catch (error) {
        throw error
    }
}

// 解析 JSON 文本字段；解析失败返回 null 供调用方提示
const parseJsonField = (text: string): Record<string, unknown> | null => {
    const trimmed = text.trim()
    if (!trimmed) {
        return {}
    }
    try {
        const parsed = JSON.parse(trimmed)
        return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null
    } catch {
        return null
    }
}

// 保存当前卡片的系统设置
const handleSubmit = async () => {
    const tab = TABS.find((item) => item.name === activeTab.value)
    if (!tab) {
        return
    }
    try {
        await formRef.value?.validateField(tab.fields)
    } catch {
        return
    }
    const params: Partial<SystemConfig> = {}
    for (const key of tab.keys) {
        if (key === 'admin_token') {
            const parsed = parseJsonField(formData.admin_token_text)
            if (parsed === null) {
                return feedback.msgError('后台token配置必须是合法的JSON对象')
            }
            ;(params as Record<string, unknown>)[key] = parsed
        } else if (key === 'user_token') {
            const parsed = parseJsonField(formData.user_token_text)
            if (parsed === null) {
                return feedback.msgError('用户token配置必须是合法的JSON对象')
            }
            ;(params as Record<string, unknown>)[key] = parsed
        } else {
            ;(params as Record<string, unknown>)[key] = formData[key]
        }
    }
    try {
        await apiWebSettingSet(params)
        appStore.getConfig()
        getData()
    } catch (error) {
        throw error
    }
}

getData()
</script>

<style lang="scss" scoped>
.system-config {
    // 工具栏绝对定位在选项卡那一行最右（父卡片 relative）
    .config-toolbar {
        position: absolute;
        top: 8px;
        right: 16px;
        z-index: 2;
    }
    // tabs header 右侧留白，给工具栏避让
    .config-tabs {
        :deep(.el-tabs__header) {
            padding-right: 120px;
        }
    }
}
</style>
