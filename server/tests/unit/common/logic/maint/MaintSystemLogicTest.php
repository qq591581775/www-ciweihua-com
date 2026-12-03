<?php

declare(strict_types=1);

namespace tests\unit\common\logic\maint;

use app\common\logic\maint\MaintSystemLogic;
use tests\TestCase;

/**
 * 系统信息逻辑测试
 */
class MaintSystemLogicTest extends TestCase
{
    public function testInfoReturnsAllSections(): void
    {
        $_SERVER['SERVER_SOFTWARE'] = 'phpunit';

        $info = MaintSystemLogic::info();

        foreach (['version', 'license', 'server', 'env', 'auth', 'process'] as $key) {
            $this->assertArrayHasKey($key, $info);
        }

        $this->assertArrayHasKey('name', $info['version']);
        $this->assertArrayHasKey('commercial', $info['license']);
        $this->assertArrayHasKey('copyright', $info['license']);
        $this->assertSame('phpunit', $this->column($info['server'], 'param')['WEB环境']['value']);
        $this->assertCount(10, $info['env']);
        $this->assertSame(
            ['backup', 'public', 'runtime', '.env', '.version', '.constant'],
            array_column($info['auth'], 'dir')
        );
        $this->assertSame(['长链接', '定时任务', '消息队列'], array_column($info['process'], 'label'));
    }

    /**
     * 把列表按指定键转成键值对
     *
     * @param array $rows
     * @param string $key
     * @return array
     */
    private function column(array $rows, string $key): array
    {
        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row[$key]] = $row;
        }

        return $result;
    }
}
