<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\exception\BusinessException;
use app\common\logic\user\UserGroupLogic;
use app\common\model\user\User;
use app\common\model\user\UserGroup;
use tests\TestCase;
use think\facade\Db;

/**
 * 用户分组逻辑测试
 */
class UserGroupLogicTest extends TestCase
{
    public function testAddCreatesGroup(): void
    {
        UserGroupLogic::add(['name' => 'VIP群', 'sort' => 10, 'status' => 1, 'remark' => '重要']);

        $group = UserGroup::where('name', 'VIP群')->findOrEmpty();
        $this->assertFalse($group->isEmpty());
        $this->assertSame(10, (int) $group->sort);
    }

    public function testEditUpdatesGroup(): void
    {
        UserGroupLogic::add(['name' => '待编辑', 'sort' => 1, 'status' => 1]);
        $group = UserGroup::where('name', '待编辑')->findOrEmpty();

        UserGroupLogic::edit(['id' => $group->id, 'name' => '编辑后', 'sort' => 5, 'status' => 0, 'remark' => '改']);

        $updated = UserGroup::find($group->id);
        $this->assertSame('编辑后', $updated->name);
        $this->assertSame(5, (int) $updated->sort);
        $this->assertSame(0, (int) $updated->status);
    }

    public function testEditMissingThrows(): void
    {
        $this->expectException(BusinessException::class);
        UserGroupLogic::edit(['id' => 999999, 'name' => 'x', 'status' => 1]);
    }

    public function testDeleteEmptyIdSucceeds(): void
    {
        // 空 id 直接返回，不抛异常
        $this->assertTrue(UserGroupLogic::delete(['id' => []]));
    }

    public function testDeleteWithUsersThrows(): void
    {
        UserGroupLogic::add(['name' => '有人组', 'sort' => 1, 'status' => 1]);
        $group = UserGroup::where('name', '有人组')->findOrEmpty();
        $user = User::create([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'gr_' . substr(uniqid(), -6),
            'nickname' => '分组用户',
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ]);
        Db::name('user_group_map')->insert([
            'user_id'     => $user->id,
            'group_id'    => $group->id,
            'create_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        $this->expectException(BusinessException::class);
        UserGroupLogic::delete(['id' => $group->id]);
    }

    public function testDeleteEmptyGroupSucceeds(): void
    {
        UserGroupLogic::add(['name' => '空组', 'sort' => 1, 'status' => 1]);
        $group = UserGroup::where('name', '空组')->findOrEmpty();

        UserGroupLogic::delete(['id' => $group->id]);

        $this->assertNull(UserGroup::find($group->id));
    }

    public function testUpdateField(): void
    {
        UserGroupLogic::add(['name' => '改字段', 'sort' => 1, 'status' => 1]);
        $group = UserGroup::where('name', '改字段')->findOrEmpty();

        (new UserGroupLogic())->update(['id' => $group->id, 'update_field' => 'sort', 'update_value' => 88]);

        $this->assertSame(88, (int) UserGroup::find($group->id)->sort);
    }

    public function testDetailReturnsUserCount(): void
    {
        UserGroupLogic::add(['name' => '详情组', 'sort' => 1, 'status' => 1]);
        $group = UserGroup::where('name', '详情组')->findOrEmpty();

        $detail = UserGroupLogic::detail(['id' => $group->id]);

        $this->assertSame('详情组', $detail['name']);
        $this->assertArrayHasKey('user_count', $detail);
    }

    public function testDetailMissingReturnsEmpty(): void
    {
        $this->assertSame([], UserGroupLogic::detail(['id' => 999999]));
    }

    public function testListsReturnsUserCount(): void
    {
        UserGroupLogic::add(['name' => '列表组', 'sort' => 1, 'status' => 1]);

        $result = (new UserGroupLogic())->lists(['name' => '列表组']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('user_count', $result['lists'][0]);
    }

    public function testStatReturnsCounts(): void
    {
        $stat = UserGroupLogic::stat();

        $this->assertArrayHasKey('total', $stat);
        $this->assertArrayHasKey('enabled', $stat);
        $this->assertArrayHasKey('disabled', $stat);
        $this->assertArrayHasKey('occupied', $stat);
        $this->assertArrayHasKey('users', $stat);
    }

    public function testAllReturnsGroups(): void
    {
        UserGroupLogic::add(['name' => '全部组', 'sort' => 1, 'status' => 1]);

        $all = UserGroupLogic::all();

        $this->assertNotEmpty($all);
        $this->assertArrayHasKey('id', $all[0]);
        $this->assertArrayHasKey('status_desc', $all[0]);
    }
}
