<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\logic\cms\CmsNavLogic;

/**
 * 站点配置.
 *
 * 站点自己的信息（站点名、logo、登录方式、协议、备案）仍来自 sys_config；
 * 底部导航与配色不再有后台装修，直接取 config/mobile.php 的内置常量。
 */
class SiteConfigLogic extends BaseLogic
{
    /**
     * 站点配置
     *
     * @return array
     */
    public static function getConfig(): array
    {
        return [
            // 文件域名，前端拼图片用
            'domain'         => SysFileLogic::getFileUrl(),
            'version'        => config('site.version'),
            // 登录方式
            'login'          => [
                'login_way'       => config('login.login_way', config('login.login_way')),
                'coerce_mobile'   => config('login.coerce_mobile', config('login.coerce_mobile')),
                'login_agreement' => config('login.login_agreement', config('login.login_agreement')),
            ],
            // 站点信息（网页端取 web 组，手机端取 wap 组，两者都不再退回后台那套）
            'website'        => [
                // 站点名称：web.name 未配时回落 site.name，前端不再写死品牌名
                'name'         => config('web.name', config('site.name')),
                'web_logo'     => SysFileLogic::getFileUrl(config('web.web_logo', '/static/image/web_logo.png')),
                'web_favicon'  => SysFileLogic::getFileUrl(config('web.web_favicon', '/favicon.ico')),
                'web_title'    => config('web.web_title'),
                'web_desc'     => config('site.desc'),
                'web_keywords' => config('site.keywords'),
                'wap_name'     => config('wap.wap_name'),
                // logo 未上传时回落仓库自带的图片，与后台「系统设置」看到的默认值一致
                'wap_logo'     => SysFileLogic::getFileUrl(config('wap.wap_logo', '/static/image/wap_logo.png')),
                // 图标未上传时统一回落仓库根 public/favicon.ico，四端同一个图标
                'wap_favicon'  => SysFileLogic::getFileUrl(config('wap.wap_favicon', '/favicon.ico')),
            ],
            // 手机端渠道
            'wapPage'        => [
                // 渠道状态 0-关闭 1-开启
                'status'      => config('wap.status', 1),
                // 关闭后访问的页面 0-空页面 1-自定义链接
                'page_status' => config('wap.page_status', 0),
                'page_url'    => config('wap.page_url', ''),
                'url'         => request()->domain() . '/wap',
            ],
            // 底部导航与配色：移动端内置，接口只做下发给尚未升级的旧客户端
            'tabbar'         => self::tabbar(),
            'style'          => self::getStyle(),
            // 站点导航（头部/底部菜单）：后台「内容 → 导航管理」维护
            'nav'            => CmsNavLogic::frontList(),
            // 站点统计（网页端埋点）
            'siteStatistics' => [
                'clarity_code' => config('siteStatistics.clarity_code'),
            ],
            // 备案信息
            'copyright'      => config('copyright.config', []),
            'admin_url'      => request()->domain() . '/admin',
            // 二维码（PC 登录页扫码）
            'qrcode'         => [
                'oa'  => self::fileUrl(config('oa_setting.qr_code', '')),
                'mnp' => self::fileUrl(config('mnp_setting.qr_code', '')),
            ],
        ];
    }

    /**
     * 政策协议
     *
     * @param string $type
     * @return array
     */
    public static function getPolicy(string $type): array
    {
        return [
            'title'   => config('agreement.' . ($type . '_title'), ''),
            'content' => config('agreement.' . ($type . '_content'), ''),
        ];
    }

    /**
     * 移动端内置配色（默认色 / 选中色）.
     *
     * @return array
     */
    public static function getStyle(): array
    {
        $style = config('mobile.tabbar_style', []);

        return is_array($style) ? $style : [];
    }

    /**
     * 移动端内置底栏
     *
     * 图标保持相对路径：小程序 / APP 直接读包内 /static 资源，
     * H5 由 tabbar 组件按构建 base（/wap/）补前缀。
     *
     * @return array
     */
    private static function tabbar(): array
    {
        $list = config('mobile.tabbar', []);
        if (!is_array($list)) {
            return [];
        }

        return array_map(function (array $item): array {
            foreach (['selected', 'unselected'] as $key) {
                $item[$key] = trim((string) ($item[$key] ?? ''));
            }
            $item['link'] = is_array($item['link'] ?? null) ? $item['link'] : [];
            $item['is_show'] = (int) ($item['is_show'] ?? 1);

            return $item;
        }, array_values(array_filter($list, 'is_array')));
    }

    /**
     * 空值不做拼域名，避免变成「域名 + 空串」这种看似有值的结果
     *
     * @param mixed $path
     * @return string
     */
    private static function fileUrl($path): string
    {
        return empty($path) ? '' : SysFileLogic::getFileUrl($path);
    }
}
