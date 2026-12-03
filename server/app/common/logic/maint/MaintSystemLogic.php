<?php

declare(strict_types=1);

namespace app\common\logic\maint;

use app\BaseLogic;
use app\common\logic\sys\SysConfigLogic;
use Throwable;
use think\facade\Db;

/**
 * 系统信息（版本、商业授权、服务器环境、扩展、目录权限、启动进程）
 */
class MaintSystemLogic extends BaseLogic
{
    /**
     * 系统信息
     *
     * @return array
     */
    public static function info(): array
    {
        return [
            'version' => self::versionInfo(),
            'license' => self::licenseInfo(),
            'server'  => self::serverInfo(),
            'env'     => self::envInfo(),
            'auth'    => self::authInfo(),
            'process' => self::processInfo(),
        ];
    }

    /**
     * 版本信息（从工作台迁移过来）
     *
     * @return array
     */
    public static function versionInfo(): array
    {
        return [
            'name'    => SysConfigLogic::get('site', 'name', 'Movesay'),
            'version' => config('site.version', ''),
            'channel' => [
                'website' => self::websiteUrl(),
                'gitee'   => (string) config('site.gitee', ''),
            ],
        ];
    }

    /**
     * 商业授权与去版权服务
     *
     * 项目当前没有独立授权表，状态读 sys_config 的 site 分组；
     * 未配置时按未授权 / 标准版展示，购买入口回落到官网联系页。
     *
     * @return array
     */
    public static function licenseInfo(): array
    {
        $purchaseUrl = (string) config('site.purchase_url', '');
        if ($purchaseUrl === '') {
            $purchaseUrl = self::websiteUrl() . '/contact';
        }

        return [
            'commercial' => [
                'status' => (string) SysConfigLogic::get('site', 'license_status', '未授权'),
                'action' => '进入官网购买授权',
                'url'    => $purchaseUrl,
            ],
            'copyright'  => [
                'status' => (string) SysConfigLogic::get('site', 'edition', '标准版'),
                'action' => '立即购买',
                'url'    => $purchaseUrl,
            ],
        ];
    }

    /**
     * 服务器信息
     *
     * @return array
     */
    public static function serverInfo(): array
    {
        return [
            [
                'param'   => '服务器系统',
                'require' => '类UNIX',
                'value'   => PHP_OS,
            ],
            [
                'param'   => 'WEB环境',
                'require' => 'Apache/Nginx/IIS',
                'value'   => $_SERVER['SERVER_SOFTWARE'] ?? '',
            ],
        ];
    }

    /**
     * 系统环境要求
     *
     * @return array
     */
    public static function envInfo(): array
    {
        $mysqlVersion = self::mysqlVersion();

        return [
            self::envRow('PHP版本', '8.0以上', compare_php('8.0.0'), PHP_VERSION),
            self::envRow(
                'MySql版本',
                '5.6-8.0',
                self::isMysqlVersionSupported($mysqlVersion),
                $mysqlVersion !== '' ? $mysqlVersion : '未知'
            ),
            self::envRow('MySqli', '开启', extension_loaded('mysqli')),
            self::envRow('Openssl', '开启', extension_loaded('openssl')),
            self::envRow('Session', '开启', function_exists('session_start') && session_status() !== PHP_SESSION_DISABLED),
            // PHP 8 已移除 safe_mode，不存在“未开启”问题，按不适用展示
            self::envRow('Safe_Mode', '开启', !ini_get('safe_mode'), '不适用（PHP 8 已移除）', 2),
            self::envRow('GD', '开启', extension_loaded('gd')),
            self::envRow('Curl', '开启', extension_loaded('curl')),
            self::envRow('Bcmath', '开启', extension_loaded('bcmath')),
            self::envRow('Upload', '开启', (bool) ini_get('file_uploads')),
        ];
    }

    /**
     * 权限状态
     *
     * @return array
     */
    public static function authInfo(): array
    {
        $paths = ['backup', 'public', 'runtime', '.env', '.version', '.constant'];

        $rows = [];
        foreach ($paths as $path) {
            $fullPath = root_path() . $path;
            $exists = file_exists($fullPath);
            $writable = $exists && is_writable($fullPath);

            $rows[] = [
                'dir'     => $path,
                'require' => '读写',
                'status'  => (int) $writable,
                'value'   => !$exists ? '不存在' : ($writable ? '读写' : '不可写'),
                'remark'  => '',
            ];
        }

        return $rows;
    }

    /**
     * 启动进程
     *
     * 长链接看 Swoole / Workerman 扩展，定时任务与消息队列看常驻命令进程；
     * 非 Linux 或 /proc 不可读时返回未知，不伪造运行状态。
     *
     * @return array
     */
    public static function processInfo(): array
    {
        $longLinkRunning = extension_loaded('swoole') || extension_loaded('workerman');
        if (!$longLinkRunning) {
            $longLinkRunning = self::hasProcess('swoole') || self::hasProcess('workerman');
        }

        return [
            self::processRow('长链接', $longLinkRunning, 'Swoole / Workerman'),
            self::processRow('定时任务', self::hasProcess('cron:run'), 'php think cron:run'),
            self::processRow('消息队列', self::hasProcess('queue:consume'), 'php think queue:consume'),
        ];
    }

    /**
     * 环境要求行
     *
     * @param string $option
     * @param string $require
     * @param bool $status
     * @param string $value
     * @param int|null $forceStatus 强制状态：0-异常 1-正常 2-不适用/未知
     * @return array
     */
    private static function envRow(
        string $option,
        string $require,
        bool $status,
        string $value = '',
        ?int $forceStatus = null
    ): array {
        if ($value === '') {
            $value = $status ? '开启' : '关闭';
        }

        return [
            'option'  => $option,
            'require' => $require,
            'status'  => $forceStatus ?? (int) $status,
            'value'   => $value,
            'remark'  => '',
        ];
    }

    /**
     * 进程状态行
     *
     * @param string $label
     * @param bool|null $running
     * @param string $remark
     * @return array
     */
    private static function processRow(string $label, ?bool $running, string $remark): array
    {
        return [
            'label'  => $label,
            'status' => $running === null ? 2 : (int) $running,
            'value'  => $running === null ? '未知' : ($running ? '已启动' : '未启动'),
            'remark' => $remark,
        ];
    }

    /**
     * 读取 MySQL 版本
     *
     * @return string
     */
    private static function mysqlVersion(): string
    {
        try {
            $rows = Db::query('SELECT VERSION() AS version');
            return trim((string) ($rows[0]['version'] ?? ''));
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * MySQL 版本是否落在项目支持区间 5.6 - 8.0
     *
     * @param string $version
     * @return bool
     */
    private static function isMysqlVersionSupported(string $version): bool
    {
        if (!preg_match('/\d+\.\d+(?:\.\d+)?/', $version, $matches)) {
            return false;
        }

        $number = $matches[0];

        return version_compare($number, '5.6.0', '>=')
            && version_compare($number, '8.1.0', '<');
    }

    /**
     * 是否存在包含指定命令的进程
     *
     * @param string $needle
     * @return bool|null null 表示当前环境无法判断
     */
    private static function hasProcess(string $needle): ?bool
    {
        if (!is_dir('/proc') || !function_exists('glob')) {
            return null;
        }

        foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $file) {
            $cmdline = @file_get_contents($file);
            if ($cmdline === false || $cmdline === '') {
                continue;
            }

            if (str_contains(str_replace("\0", ' ', $cmdline), $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 官网地址
     *
     * @return string
     */
    private static function websiteUrl(): string
    {
        $url = (string) config('site.url', '');
        if ($url === '') {
            $url = (string) request()->domain();
        }

        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        return rtrim($url, '/');
    }
}
