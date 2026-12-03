<?php

declare(strict_types=1);

namespace tests\integration\adminapi\user;

use app\common\model\user\User;
use app\common\model\user\UserGroup;
use app\common\model\user\UserGroupMap;
use tests\HttpTestCase;

/**
 * 用户主接口集成测试（adminapi/user.index/*）
 *
 * 覆盖 options / lists / detail / update（状态、分组分配）。
 */
class UserIndexHttpTest extends HttpTestCase
{
    /**
     * 字典选项：注册终端 / 状态下拉
     */
    public function testOptionsReturnsTerminalStatus(): void
    {
        $res = $this->get('/adminapi/user.index/options');

        $this->assertSuccess($res);
        $this->assertNotEmpty($res['data']['terminal']);
        $this->assertNotEmpty($res['data']['status']);
    }

    /**
     * 列表：返回用户并带分组关联
     */
    public function testListsDecorateMaps(): void
    {
        $user = User::create([
            'username' => 'ix_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'nickname' => '集成用户',
            'status'   => 1,
        ]);
        $group = UserGroup::create(['name' => 'ig_' . uniqid(), 'sort' => 0, 'status' => 1]);
        UserGroupMap::create(['group_id' => (int) $group->id, 'user_id' => (int) $user->id]);

        $res = $this->get('/adminapi/user.index/lists');

        $this->assertSuccess($res);
        $found = false;
        foreach ($res['data']['lists'] as $row) {
            if ((int) $row['id'] !== (int) $user->id) {
                continue;
            }
            $found = true;
            $this->assertSame([(int) $group->id], $row['group_ids']);
            $this->assertSame($group->name, $row['group_name']);
            $this->assertArrayNotHasKey('password', $row);
        }
        $this->assertTrue($found, '新建用户应出现在列表');
    }

    /**
     * 列表：按分组过滤（EXISTS 子查询）
     */
    public function testListsFilterByGroup(): void
    {
        $user = User::create([
            'username' => 'ixg_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);
        $group = UserGroup::create(['name' => 'igf_' . uniqid(), 'sort' => 0, 'status' => 1]);
        UserGroupMap::create(['group_id' => (int) $group->id, 'user_id' => (int) $user->id]);

        $res = $this->get('/adminapi/user.index/lists', ['group_id' => $group->id]);

        $this->assertSuccess($res);
        $found = false;
        foreach ($res['data']['lists'] as $row) {
            if ((int) $row['id'] === (int) $user->id) {
                $found = true;
            }
        }
        $this->assertTrue($found);
    }

    /**
     * 列表：按未归属分组过滤（group_id=0）
     */
    public function testListsFilterByNoGroup(): void
    {
        $user = User::create([
            'username' => 'ixn_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);

        $res = $this->get('/adminapi/user.index/lists', ['group_id' => 0]);

        $this->assertSuccess($res);
        $found = false;
        foreach ($res['data']['lists'] as $row) {
            if ((int) $row['id'] === (int) $user->id) {
                $found = true;
                $this->assertSame([], $row['group_ids']);
            }
        }
        $this->assertTrue($found);
    }

    /**
     * 列表：按状态过滤
     */
    public function testListsFilterByStatus(): void
    {
        $user = User::create([
            'username' => 'ixs_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 0,
        ]);

        $res = $this->get('/adminapi/user.index/lists', ['status' => 0]);

        $this->assertSuccess($res);
        $found = false;
        foreach ($res['data']['lists'] as $row) {
            if ((int) $row['id'] !== (int) $user->id) {
                continue;
            }
            $found = true;
            $this->assertSame(0, (int) $row['status']);
        }
        $this->assertTrue($found);
    }

    /**
     * 详情：返回用户并带关联与状态描述
     */
    public function testDetailReturnsUser(): void
    {
        $user = User::create([
            'username' => 'ixd_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);

        $res = $this->get('/adminapi/user.index/detail', ['id' => $user->id]);

        $this->assertSuccess($res);
        $this->assertSame((int) $user->id, (int) $res['data']['id']);
        $this->assertArrayHasKey('status_desc', $res['data']);
        $this->assertArrayHasKey('terminal_desc', $res['data']);
        $this->assertArrayNotHasKey('password', $res['data']);
    }

    /**
     * 详情：用户不存在被验证器拦截
     */
    public function testDetailMissingReturnsEmpty(): void
    {
        $res = $this->get('/adminapi/user.index/detail', ['id' => 999999]);

        $this->assertFailed($res);
        $this->assertStringContainsString('用户不存在', (string) ($res['msg'] ?? ''));
    }

    /**
     * 更新：改状态为禁用
     */
    public function testUpdateStatus(): void
    {
        $user = User::create([
            'username' => 'ixu_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);

        $res = $this->post('/adminapi/user.index/update', [
            'id'           => $user->id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);

        $this->assertSuccess($res);
        $this->assertSame(0, (int) User::findOrEmpty((int) $user->id)->status);
    }

    /**
     * 更新：分配分组
     */
    public function testUpdateGroup(): void
    {
        $user = User::create([
            'username' => 'ixug_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);
        $group = UserGroup::create(['name' => 'iug_' . uniqid(), 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.index/update', [
            'id'           => $user->id,
            'update_field' => 'group_id',
            'update_value' => $group->id,
        ]);

        $this->assertSuccess($res);
        $this->assertSame(1, UserGroupMap::where('user_id', $user->id)->count());
    }

    /**
     * 更新：分组停用时报错
     */
    public function testUpdateDisabledGroupFails(): void
    {
        $user = User::create([
            'username' => 'ixug2_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);
        $group = UserGroup::create(['name' => 'iug2_' . uniqid(), 'sort' => 0, 'status' => 0]);

        $res = $this->post('/adminapi/user.index/update', [
            'id'           => $user->id,
            'update_field' => 'group_id',
            'update_value' => $group->id,
        ]);

        $this->assertFailed($res);
        $this->assertStringContainsString('已停用', (string) ($res['msg'] ?? ''));
    }

    /**
     * 更新：非法字段报错
     */
    public function testUpdateIllegalFieldFails(): void
    {
        $user = User::create([
            'username' => 'ixui_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);

        $res = $this->post('/adminapi/user.index/update', [
            'id'           => $user->id,
            'update_field' => 'id',
            'update_value' => 1,
        ]);

        $this->assertFailed($res);
    }
}
