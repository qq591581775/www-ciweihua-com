<?php

declare(strict_types=1);

namespace tests\unit\app;

use think\facade\Config;
use think\facade\Db;
use tests\TestCase;

/**
 * app/common.php 全局函数测试
 *
 * 覆盖：密码加解密 / 令牌 / 超级管理员判断 / 时间格式化 / PHP 版本 / 目录可写 /
 * 一维转树 / 递归删目录 / 富文本域名处理 / 业务编号生成。
 * 事务自动回滚，build_sn 只读不写，不会污染数据库。
 */
class CommonFunctionsTest extends TestCase
{
    /**
     * create_password + verify_password：明文可校验，错误密码被拒
     */
    public function testPassword(): void
    {
        $hash = create_password('abc12345');

        $this->assertNotSame('abc12345', $hash);
        $this->assertTrue(verify_password('abc12345', $hash));
        $this->assertFalse(verify_password('wrong', $hash));
    }

    /**
     * create_token：不同 extra 生成不同令牌，长度 32（md5）
     */
    public function testCreateToken(): void
    {
        $a = create_token();
        $b = create_token('u1');

        $this->assertSame(32, strlen($a));
        $this->assertSame(32, strlen($b));
        $this->assertNotSame($a, $b);
        $this->assertNotSame($b, create_token('u2'));
    }

    /**
     * is_super_admin：系统固定为 id=1 的管理员
     */
    public function testIsSuperAdmin(): void
    {
        $this->assertTrue(is_super_admin(1));
        $this->assertFalse(is_super_admin(2));
        $this->assertFalse(is_super_admin(0));
        $this->assertFalse(is_super_admin(-1));
    }

    /**
     * datetime：null 取当前、数字取时间戳、字符串解析
     */
    public function testDatetime(): void
    {
        $this->assertSame(date('Y-m-d H:i:s'), datetime(null));
        // 0 被视为空，取当前时间（empty(0) 为真）
        $this->assertSame(date('Y-m-d H:i:s'), datetime(0));
        $this->assertSame('2020-01-02 00:00:00', datetime('2020-01-02 00:00:00', 'Y-m-d H:i:s'));
        $this->assertSame('2021-03-04', datetime(1614801600, 'Y-m-d'));
    }

    /**
     * compare_php：当前版本 >= 目标
     */
    public function testComparePhp(): void
    {
        $this->assertTrue(compare_php('7.0'));
        $this->assertTrue(compare_php(PHP_VERSION));
        $this->assertFalse(compare_php('99.0'));
    }

    /**
     * check_dir_write：应用根下存在的目录可写，不存在返回 false
     */
    public function testCheckDirWrite(): void
    {
        $this->assertTrue(check_dir_write('runtime'));
        $this->assertFalse(check_dir_write('no_such_dir_xyz'));
    }

    /**
     * linear_to_tree：按 pid 组装子节点
     */
    public function testLinearToTree(): void
    {
        $rows = [
            ['id' => 1, 'pid' => 0, 'name' => 'A'],
            ['id' => 2, 'pid' => 0, 'name' => 'B'],
            ['id' => 3, 'pid' => 1, 'name' => 'A1'],
            ['id' => 4, 'pid' => 3, 'name' => 'A1a'],
        ];

        $tree = linear_to_tree($rows);
        $this->assertCount(2, $tree);
        $this->assertSame('A', $tree[0]['name']);
        $this->assertArrayHasKey('sub', $tree[0]);
        $this->assertSame('A1', $tree[0]['sub'][0]['name']);
        $this->assertSame('A1a', $tree[0]['sub'][0]['sub'][0]['name']);
        // 无子节点不挂 sub
        $this->assertArrayNotHasKey('sub', $tree[1]);
    }

    /**
     * del_target_dir：删文件、删目录（含自身）
     */
    public function testDelTargetDir(): void
    {
        $base = sys_get_temp_dir() . '/movesay_del_' . uniqid();
        mkdir($base . '/a/b', 0777, true);
        file_put_contents($base . '/a/f1.txt', 'x');
        file_put_contents($base . '/a/b/f2.txt', 'y');

        // 不删自身
        $this->assertTrue(del_target_dir($base, false));
        $this->assertDirectoryExists($base);

        // 删自身
        $this->assertTrue(del_target_dir($base, true));
        $this->assertDirectoryDoesNotExist($base);

        // 不存在返回 false
        $this->assertFalse(del_target_dir($base, true));
    }

    /**
     * clear_file_domain + get_file_domain：相对路径补域名、带域名去域名
     */
    public function testFileDomain(): void
    {
        try {
            // 用非 local 通道，domain 确定可断言（整组替换，Storage 配置按 storage.* 读）
            Config::set(['storage' => [
                'default' => 'aliyun',
                'aliyun'  => ['domain' => 'https://cdn.example.com'],
            ]], null);
            \think\facade\Cache::delete('STORAGE_DEFAULT');
            \think\facade\Cache::delete('STORAGE_ENGINE');

            $content = '<p>hi</p><img src="https://cdn.example.com/uploads/a.png" alt="a"><video src="https://cdn.example.com/uploads/v.mp4"></video>';
            // 已带域名：get_file_domain 原样返回（负向断言跳过）；clear_file_domain 去域名转相对路径
            $this->assertSame($content, get_file_domain($content));
            $this->assertSame('<p>hi</p><img src="/uploads/a.png" alt="a"><video src="https://cdn.example.com/uploads/v.mp4"></video>', clear_file_domain($content));

            $relative = '<p>hi</p><img src="/uploads/a.png" alt="a"><video src="/uploads/v.mp4"></video>';
            $withDomain = '<p>hi</p><img src="https://cdn.example.com/uploads/a.png" alt="a"><video src="https://cdn.example.com/uploads/v.mp4"></video>';
            // 相对路径：get_file_domain 补域名；clear_file_domain 无域名可去，原样返回
            $this->assertSame($withDomain, get_file_domain($relative));
            $this->assertSame($relative, clear_file_domain($relative));

            // 空串原样返回
            $this->assertSame('', get_file_domain(''));
            $this->assertSame('', clear_file_domain(''));
        } finally {
            Config::set(['storage' => ['default' => 'local']], null);
            \think\facade\Cache::delete('STORAGE_DEFAULT');
            \think\facade\Cache::delete('STORAGE_ENGINE');
        }
    }

    /**
     * build_sn：maxRetry<=0 抛异常
     */
    public function testBuildSnRejectsZeroRetry(): void
    {
        $this->expectException(\RuntimeException::class);
        build_sn(\app\common\model\user\User::class, 'M', 'sn', 4, [], 'YmdHis', 0);
    }

    /**
     * build_sn：能生成唯一编号
     */
    public function testBuildSnGenerates(): void
    {
        $before = time();
        $sn     = build_sn(\app\common\model\user\User::class, 'M', 'sn', 4, [], 'YmdHis', 3);

        // 前缀 1 + 时间 14 + 后缀 4；时间前缀允许跨秒，避免整点边界导致偶发失败
        $this->assertMatchesRegularExpression('/^M\d{18}$/', $sn);
        $snTime = strtotime(substr($sn, 1, 14));
        $this->assertGreaterThanOrEqual($before, $snTime);
        $this->assertLessThanOrEqual(time(), $snTime);
    }
}
