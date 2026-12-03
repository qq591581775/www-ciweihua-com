<?php

declare(strict_types=1);

namespace tests\integration\adminapi\user;

use app\common\model\user\User;
use app\common\model\user\UserGroup;
use app\common\model\user\UserGroupMap;
use tests\HttpTestCase;

/**
 * 用户分组接口集成测试（adminapi/user.group/*）
 *
 * 覆盖 options / stat / lists / detail / add / edit / delete / update / all
 * 全链路：控制器 → 验证器 → Logic → Model → 数据库，默认注入超管 token。
 */
class UserGroupHttpTest extends HttpTestCase
{
    /**
     * 字典选项：状态档位
     */
    public function testOptionsReturnsStatusOptions(): void
    {
        $res = $this->get('/adminapi/user.group/options');

        $this->assertSuccess($res);
        $this->assertNotEmpty($res['data']['status']);
    }

    /**
     * 汇总：total/enabled/disabled/occupied/users
     */
    public function testStatCountsGroupsAndUsers(): void
    {
        $res = $this->get('/adminapi/user.group/stat');

        $this->assertSuccess($res);
        $this->assertArrayHasKey('total', $res['data']);
        $this->assertArrayHasKey('enabled', $res['data']);
        $this->assertArrayHasKey('disabled', $res['data']);
        $this->assertArrayHasKey('occupied', $res['data']);
        $this->assertArrayHasKey('users', $res['data']);
    }

    /**
     * 列表：默认返回全部分组（含停用）并带人数
     */
    public function testListsReturnsGroupsWithUserCount(): void
    {
        $group = UserGroup::create([
            'name'   => 'it_group_' . uniqid(),
            'sort'   => 10,
            'status' => 1,
        ]);
        $user = User::create([
            'username'    => 'it_user_' . uniqid(),
            'password'    => create_password('123456'),
            'mobile'      => '',
            'nickname'    => 'IT',
            'status'      => 1,
        ]);
        UserGroupMap::create([
            'group_id' => (int) $group->id,
            'user_id'  => (int) $user->id,
        ]);

        $res = $this->get('/adminapi/user.group/lists');

        $this->assertSuccess($res);
        $this->assertGreaterThanOrEqual(1, $res['data']['count']);
        $found = false;
        foreach ($res['data']['lists'] as $row) {
            if ((int) $row['id'] === (int) $group->id) {
                $found = true;
                $this->assertSame(1, (int) $row['user_count']);
                $this->assertArrayHasKey('status_desc', $row);
            }
        }
        $this->assertTrue($found, '新建分组应出现在列表');
    }

    /**
     * 列表：按名称关键词过滤
     */
    public function testListsFiltersByName(): void
    {
        $group = UserGroup::create([
            'name'   => 'kw_' . uniqid(),
            'sort'   => 0,
            'status' => 1,
        ]);

        $res = $this->get('/adminapi/user.group/lists', ['name' => $group->name]);

        $this->assertSuccess($res);
        $this->assertSame(1, $res['data']['count']);
        $this->assertSame((int) $group->id, (int) $res['data']['lists'][0]['id']);
    }

    /**
     * 详情：返回分组与人数
     */
    public function testDetailReturnsGroupWithCount(): void
    {
        $group = UserGroup::create([
            'name'   => 'detail_' . uniqid(),
            'sort'   => 5,
            'status' => 1,
        ]);

        $res = $this->get('/adminapi/user.group/detail', ['id' => $group->id]);

        $this->assertSuccess($res);
        $this->assertSame((int) $group->id, (int) $res['data']['id']);
        $this->assertArrayHasKey('status_desc', $res['data']);
    }

    /**
     * 详情：分组缺失被验证器拦截
     */
    public function testDetailMissingReturnsEmpty(): void
    {
        $res = $this->get('/adminapi/user.group/detail', ['id' => 999999]);

        $this->assertFailed($res);
        $this->assertStringContainsString('分组不存在', (string) ($res['msg'] ?? ''));
    }

    /**
     * 新增：创建分组并返回 id
     */
    public function testAddCreatesGroup(): void
    {
        $res = $this->post('/adminapi/user.group/add', [
            'name'   => 'add_' . uniqid(),
            'sort'   => 20,
            'status' => 1,
            'remark' => '集成测试',
        ]);

        $this->assertSuccess($res);
        $this->assertNotEmpty($res['data']['id']);
        $this->assertFalse(UserGroup::findOrEmpty((int) $res['data']['id'])->isEmpty());
    }

    /**
     * 新增：缺少名称报参数错误
     */
    public function testAddWithoutNameFails(): void
    {
        $res = $this->post('/adminapi/user.group/add', [
            'status' => 1,
        ]);

        $this->assertFailed($res);
    }

    /**
     * 新增：重复名称报已存在
     */
    public function testAddDuplicateNameFails(): void
    {
        $name = 'dup_' . uniqid();
        UserGroup::create(['name' => $name, 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.group/add', [
            'name'   => $name,
            'status' => 1,
        ]);

        $this->assertFailed($res);
        $this->assertStringContainsString('已存在', (string) ($res['msg'] ?? ''));
    }

    /**
     * 编辑：更新分组
     */
    public function testEditUpdatesGroup(): void
    {
        $group = UserGroup::create(['name' => 'edit_' . uniqid(), 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.group/edit', [
            'id'     => $group->id,
            'name'   => 'edited_' . uniqid(),
            'sort'   => 30,
            'status' => 0,
            'remark' => 'x',
        ]);

        $this->assertSuccess($res);
        $this->assertSame(0, (int) UserGroup::findOrEmpty((int) $group->id)->status);
    }

    /**
     * 编辑：分组不存在报错
     */
    public function testEditMissingFails(): void
    {
        $res = $this->post('/adminapi/user.group/edit', [
            'id'     => 999999,
            'name'   => 'nope',
            'status' => 1,
        ]);

        $this->assertFailed($res);
    }

    /**
     * 删除：删除空分组
     */
    public function testDeleteRemovesGroup(): void
    {
        $group = UserGroup::create(['name' => 'del_' . uniqid(), 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.group/delete', ['id' => $group->id]);

        $this->assertSuccess($res);
        $this->assertTrue(UserGroup::findOrEmpty((int) $group->id)->isEmpty());
    }

    /**
     * 删除：分组下仍有用户时拦下
     */
    public function testDeleteOccupiedGroupFails(): void
    {
        $group = UserGroup::create(['name' => 'occ_' . uniqid(), 'sort' => 0, 'status' => 1]);
        $user  = User::create([
            'username' => 'occ_user_' . uniqid(),
            'password' => create_password('123456'),
            'mobile'   => '',
            'status'   => 1,
        ]);
        UserGroupMap::create(['group_id' => (int) $group->id, 'user_id' => (int) $user->id]);

        $res = $this->post('/adminapi/user.group/delete', ['id' => $group->id]);

        $this->assertFailed($res);
        $this->assertStringContainsString('仍有用户', (string) ($res['msg'] ?? ''));
    }

    /**
     * 单字段更新：改状态
     */
    public function testUpdateStatus(): void
    {
        $group = UserGroup::create(['name' => 'up_' . uniqid(), 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.group/update', [
            'id'           => $group->id,
            'update_field' => 'status',
            'update_value' => 0,
        ]);

        $this->assertSuccess($res);
        $this->assertSame(0, (int) UserGroup::findOrEmpty((int) $group->id)->status);
    }

    /**
     * 单字段更新：非法字段报错
     */
    public function testUpdateIllegalFieldFails(): void
    {
        $group = UserGroup::create(['name' => 'upf_' . uniqid(), 'sort' => 0, 'status' => 1]);

        $res = $this->post('/adminapi/user.group/update', [
            'id'           => $group->id,
            'update_field' => 'id',
            'update_value' => 99,
        ]);

        $this->assertFailed($res);
    }

    /**
     * 全部：含停用分组
     */
    public function testAllReturnsGroupsIncludingDisabled(): void
    {
        $group = UserGroup::create(['name' => 'all_' . uniqid(), 'sort' => 0, 'status' => 0]);

        $res = $this->get('/adminapi/user.group/all');

        $this->assertSuccess($res);
        $found = false;
        foreach ($res['data'] as $row) {
            if ((int) $row['id'] === (int) $group->id) {
                $found = true;
                $this->assertSame(0, (int) $row['status']);
            }
        }
        $this->assertTrue($found, '停用分组也应返回');
    }
}
