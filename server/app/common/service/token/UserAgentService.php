<?php

declare(strict_types=1);

namespace app\common\service\token;

/**
 * User-Agent 解析：把登录请求的 UA 折成一个简短可读的浏览器/客户端标识
 */
class UserAgentService
{
    /**
     * 解析 User-Agent 为「浏览器 · 系统」形式的标识
     *
     * @param string $ua 原始 User-Agent
     * @return string 形如「Chrome · Windows」「微信小程序 · iOS」，UA 为空时返回空串
     */
    public static function parse(string $ua): string
    {
        $ua = trim($ua);
        if ('' === $ua) {
            return '';
        }

        $browser = self::browser($ua);
        $os      = self::os($ua);

        return '' !== $os ? $browser . ' · ' . $os : $browser;
    }

    /**
     * 识别浏览器/客户端名称
     *
     * @param string $ua
     * @return string
     */
    private static function browser(string $ua): string
    {
        // 微信生态优先：小程序 UA 同时含 MicroMessenger 与 miniProgram
        if (preg_match('/miniProgram/i', $ua)) {
            return '微信小程序';
        }
        if (preg_match('/MicroMessenger/i', $ua)) {
            return '微信内置浏览器';
        }
        // 顺序敏感：Edge/Opera 的 UA 同时带 Chrome、Safari 标记，必须先判专有壳；
        // Chrome 的 UA 也带 Safari 标记，故 Chrome 先于 Safari
        $map = [
            '/Edg(?:e|A|iOS)?\//i'   => 'Edge',
            '/OPR\/|Opera/i'         => 'Opera',
            '/(?:Chrome|CriOS)\//i'  => 'Chrome',
            '/Firefox|FxiOS\//i'     => 'Firefox',
            '/Safari\//i'            => 'Safari',
        ];
        foreach ($map as $re => $name) {
            if (preg_match($re, $ua)) {
                return $name;
            }
        }

        return '未知浏览器';
    }

    /**
     * 识别操作系统
     *
     * @param string $ua
     * @return string 无法识别时返回空串
     */
    private static function os(string $ua): string
    {
        // 顺序敏感：iOS 的 UA 含「like Mac OS X」，必须先判 iPhone/iPad/iPod；
        // Android 的 UA 含「Linux;」，必须先判 Android 再判 Linux
        $map = [
            '/Windows NT/i'          => 'Windows',
            '/iPhone|iPad|iPod/i'    => 'iOS',
            '/Mac OS X|Macintosh/i'  => 'macOS',
            '/Android/i'             => 'Android',
            '/HarmonyOS|OpenHarmony/i' => 'HarmonyOS',
            '/Linux|X11/i'           => 'Linux',
        ];
        foreach ($map as $re => $name) {
            if (preg_match($re, $ua)) {
                return $name;
            }
        }

        return '';
    }
}
