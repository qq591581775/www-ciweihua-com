<?php

declare(strict_types=1);

namespace tests\unit\common\logic\admin;

use app\common\logic\admin\AdminLogLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminLog;
use think\facade\Db;
use tests\TestCase;

/**
 * 管理员操作日志逻辑测试
 */
class AdminLogLogicTest extends TestCase
{
    public function testTableOnlyKeepsUpstreamLogColumns(): void
    {
        $fields = array_map('strval', Db::name('admin_log')->getTableFields());

        $this->assertContains('terminal', $fields, '日志表应记录客户端终端');
        foreach (['admin_name', 'account', 'type'] as $removed) {
            $this->assertNotContains($removed, $fields, '日志表不应保留历史字段：' . $removed);
        }
    }

    public function testListsFlattensAdminAndTerminalLabel(): void
    {
        $admin = Admin::create([
            'nickname' => '日志管理员',
            'username' => 'log_admin_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);

        $log = AdminLog::create([
            'admin_id' => $admin->id,
            'terminal' => 'admin',
            'action'   => '新增测试数据',
            'url'      => '/adminapi/test/add',
            'params'   => '{}',
            'result'   => '{"code":1}',
            'ip'       => '127.0.0.1',
        ]);

        $result = (new AdminLogLogic())->lists(['id' => $log->id]);

        $this->assertSame(1, $result['count']);
        $this->assertSame('日志管理员', $result['lists'][0]['admin_name']);
        $this->assertSame('平台端', $result['lists'][0]['terminal_desc']);
        $this->assertArrayNotHasKey('admin', $result['lists'][0]);
    }

    public function testDetailReturnsAdminNameAndTerminal(): void
    {
        $admin = Admin::create([
            'nickname' => '详情管理员',
            'username' => 'detail_admin_' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'status'   => 1,
        ]);

        $log = AdminLog::create([
            'admin_id' => $admin->id,
            'terminal' => 'admin',
            'action'   => '修改测试数据',
            'url'      => '/adminapi/test/edit',
            'params'   => '{}',
            'result'   => '{"code":1}',
            'ip'       => '127.0.0.1',
        ]);

        $detail = (new AdminLogLogic())->detail(['id' => $log->id]);

        $this->assertSame('详情管理员', $detail['admin_name']);
        $this->assertSame('admin', $detail['terminal']);
        $this->assertSame('平台端', $detail['terminal_desc']);
        $this->assertArrayNotHasKey('admin', $detail);
    }
}
