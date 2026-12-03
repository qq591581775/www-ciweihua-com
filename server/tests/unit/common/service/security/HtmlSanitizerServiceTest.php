<?php

declare(strict_types=1);

namespace tests\unit\common\service\security;

use app\common\service\security\HtmlSanitizerService;
use tests\TestCase;

/**
 * 富文本白名单清洗测试
 */
class HtmlSanitizerServiceTest extends TestCase
{
    public function testRemovesScriptEventAndJavascriptUrl(): void
    {
        $html = '<p onclick="evil()">正文<script>alert(1)</script>'
            . '<a href="javascript:alert(1)">点我</a>'
            . '<img src="/a.png" onerror="alert(2)" /></p>';

        $clean = HtmlSanitizerService::clean($html);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringContainsString('正文', $clean);
        $this->assertStringContainsString('/a.png', $clean);
    }

    public function testExternalLinkGetsSafeRel(): void
    {
        $clean = HtmlSanitizerService::clean('<a href="https://example.com/a">外部</a>');

        $this->assertStringContainsString('noopener', $clean);
        $this->assertStringContainsString('noreferrer', $clean);
        $this->assertStringContainsString('nofollow', $clean);
    }

    public function testInternalLinkKeepsNoFollowOut(): void
    {
        $clean = HtmlSanitizerService::clean('<a href="/web/news">站内</a>');

        $this->assertStringContainsString('noopener', $clean);
        $this->assertStringNotContainsString('nofollow', $clean);
    }

    public function testBlankContentReturnsEmptyString(): void
    {
        $this->assertSame('', HtmlSanitizerService::clean('   '));
    }
}
