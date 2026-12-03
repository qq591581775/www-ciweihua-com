<?php

declare(strict_types=1);

namespace tests\unit\common\service;

use app\common\service\token\UserAgentService;
use PHPUnit\Framework\TestCase;

/**
 * User-Agent 解析服务单元测试
 *
 * parse() 把登录请求的 UA 折成「浏览器 · 系统」形式的简短标识。
 * 这里是纯函数，不连库，直接以各类真实 UA 断言解析结果。
 */
class UserAgentServiceTest extends TestCase
{
    /**
     * 空 UA 返回空串
     */
    public function testEmptyUaReturnsEmptyString(): void
    {
        self::assertSame('', UserAgentService::parse(''));
        self::assertSame('', UserAgentService::parse('   '));
    }

    /**
     * 桌面浏览器识别：Chrome / Edge / Firefox / Safari / Opera 各自命中
     */
    public function testDesktopBrowsers(): void
    {
        self::assertSame('Chrome · Windows', UserAgentService::parse(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ));

        self::assertSame('Edge · Windows', UserAgentService::parse(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0'
        ));

        self::assertSame('Firefox · Windows', UserAgentService::parse(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:122.0) Gecko/20100101 Firefox/122.0'
        ));

        self::assertSame('Safari · macOS', UserAgentService::parse(
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15'
        ));

        self::assertSame('Opera · Windows', UserAgentService::parse(
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 OPR/106.0.0.0'
        ));
    }

    /**
     * 移动端浏览器识别：iOS / Android 各自命中
     */
    public function testMobileBrowsers(): void
    {
        self::assertSame('Chrome · Android', UserAgentService::parse(
            'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36'
        ));

        self::assertSame('Safari · iOS', UserAgentService::parse(
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'
        ));
    }

    /**
     * 微信生态优先：小程序先于内置浏览器，内置浏览器再先于普通 Chrome
     */
    public function testWechatEcosystemPriority(): void
    {
        // 小程序 UA 同时含 miniProgram 与 MicroMessenger，必须判为小程序
        self::assertSame('微信小程序 · iOS', UserAgentService::parse(
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 MicroMessenger/8.0.49(0x18003123) miniProgram/1.0'
        ));

        // 微信内置浏览器：含 MicroMessenger 但无 miniProgram
        self::assertSame('微信内置浏览器 · Android', UserAgentService::parse(
            'Mozilla/5.0 (Linux; Android 13; M2012K11AC) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/110.0.0.0 Mobile Safari/537.36 MicroMessenger/8.0.49'
        ));
    }

    /**
     * 顺序敏感：iOS 的 UA 含 like Mac OS X，必须先判 iOS 再判 macOS；Android 含 Linux; 同理
     */
    public function testOsOrderSensitivity(): void
    {
        // 含 like Mac OS X，但 iPhone 必须先判成 iOS 而非 macOS
        self::assertStringContainsString(
            'iOS',
            UserAgentService::parse(
                'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1'
            )
        );

        // 含 Linux;，但 Android 必须先判成 Android 而非 Linux
        self::assertStringContainsString(
            'Android',
            UserAgentService::parse(
                'Mozilla/5.0 (Linux; Android 12; SM-G991B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/110.0.0.0 Mobile Safari/537.36'
            )
        );
    }

    /**
     * HarmonyOS 与 Linux / 纯系统识别
     */
    public function testHarmonyAndLinux(): void
    {
        self::assertSame('Chrome · HarmonyOS', UserAgentService::parse(
            'Mozilla/5.0 (Linux; HarmonyOS 4.0; HUAWEI ALN-AL00) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36'
        ));

        // 只有浏览器标识，无操作系统 → 只返回浏览器名
        self::assertSame('Chrome', UserAgentService::parse(
            'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ));
    }

    /**
     * 完全无法识别的 UA：浏览器与系统都回退到兜底
     */
    public function testUnknownUa(): void
    {
        self::assertSame('未知浏览器', UserAgentService::parse(
            'SomeTotallyUnknownClient/1.0'
        ));
    }
}
