<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\enum\user\UserAddressIsDefaultEnum;
use app\common\exception\BusinessException;
use app\common\logic\user\UserAddressLogic;
use app\common\model\user\User;
use app\common\model\user\UserAddress;
use tests\TestCase;

/**
 * 用户收货地址逻辑测试
 */
class UserAddressLogicTest extends TestCase
{
    private function makeUser(): User
    {
        return User::create([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'ad_' . substr(uniqid(), -6),
            // user.nickname 唯一索引：同一测试里建多个用户必须各用不同昵称
            'nickname' => '地址用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ]);
    }

    private function makeAddress(int $userId, array $extra = []): UserAddress
    {
        return UserAddress::create(array_merge([
            'user_id'   => $userId,
            'consignee' => '张三',
            'mobile'    => '13800138000',
            'province'  => '广东省',
            'city'      => '广州市',
            'district'  => '天河区',
            'detail'    => '某某路1号',
            'is_default' => UserAddressIsDefaultEnum::NO->value,
        ], $extra));
    }

    public function testAddFirstAddressBecomesDefault(): void
    {
        $user = $this->makeUser();

        $result = UserAddressLogic::add((int) $user->id, [
            'consignee' => '李四',
            'mobile'    => '13900139000',
            'province'  => '广东省',
            'city'      => '深圳市',
            'district'  => '南山区',
            'detail'    => '科技园1号',
        ]);

        $address = UserAddress::find($result['id']);
        $this->assertSame(UserAddressIsDefaultEnum::YES->value, (int) $address->is_default);
    }

    public function testAddExplicitDefaultClearsOthers(): void
    {
        $user = $this->makeUser();
        $first = $this->makeAddress((int) $user->id, ['is_default' => UserAddressIsDefaultEnum::YES->value]);

        $second = UserAddressLogic::add((int) $user->id, [
            'consignee'  => '王五',
            'mobile'     => '13700137000',
            'province'   => '北京市',
            'city'       => '北京市',
            'district'   => '海淀区',
            'detail'     => '中关村1号',
            'is_default' => UserAddressIsDefaultEnum::YES->value,
        ]);

        $this->assertSame(0, (int) UserAddress::find($first->id)->is_default);
        $this->assertSame(UserAddressIsDefaultEnum::YES->value, (int) UserAddress::find($second['id'])->is_default);
    }

    public function testEditUpdatesAddress(): void
    {
        $user = $this->makeUser();
        $addr = $this->makeAddress((int) $user->id);

        UserAddressLogic::edit((int) $user->id, [
            'id'        => $addr->id,
            'consignee' => '赵六',
            'mobile'    => '13600136000',
            'province'  => '上海市',
            'city'      => '上海市',
            'district'  => '浦东新区',
            'detail'    => '世纪大道1号',
        ]);

        $updated = UserAddress::find($addr->id);
        $this->assertSame('赵六', $updated->consignee);
        $this->assertSame('上海市', $updated->province);
    }

    public function testEditOthersAddressThrows(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $addr  = $this->makeAddress((int) $userA->id);

        $this->expectException(BusinessException::class);
        UserAddressLogic::edit((int) $userB->id, [
            'id'        => $addr->id,
            'consignee' => '越权',
            'mobile'    => '13500135000',
            'province'  => '广东省',
            'city'      => '广州市',
            'district'  => '天河区',
            'detail'    => '某路',
        ]);
    }

    public function testRemoveOwnDeletesAndKeepsDefault(): void
    {
        $user = $this->makeUser();
        $this->makeAddress((int) $user->id, ['is_default' => UserAddressIsDefaultEnum::YES->value]);
        $second = $this->makeAddress((int) $user->id);

        UserAddressLogic::removeOwn((int) $user->id, (int) $second->id);

        // 剩一条且是默认：删除非默认的不影响默认
        $remaining = UserAddress::where('user_id', $user->id)->findOrEmpty();
        $this->assertSame(UserAddressIsDefaultEnum::YES->value, (int) $remaining->is_default);
    }

    public function testSetDefaultSwitchesDefault(): void
    {
        $user = $this->makeUser();
        $first = $this->makeAddress((int) $user->id, ['is_default' => UserAddressIsDefaultEnum::YES->value]);
        $second = $this->makeAddress((int) $user->id);

        UserAddressLogic::setDefault((int) $user->id, (int) $second->id);

        $this->assertSame(0, (int) UserAddress::find($first->id)->is_default);
        $this->assertSame(UserAddressIsDefaultEnum::YES->value, (int) UserAddress::find($second->id)->is_default);
    }

    public function testDeleteRemovesAndPromotesDefault(): void
    {
        $user = $this->makeUser();
        $def  = $this->makeAddress((int) $user->id, ['is_default' => UserAddressIsDefaultEnum::YES->value]);
        $this->makeAddress((int) $user->id);

        UserAddressLogic::delete(['id' => $def->id]);

        $remaining = UserAddress::where('user_id', $user->id)->order('id', 'asc')->findOrEmpty();
        $this->assertSame(UserAddressIsDefaultEnum::YES->value, (int) $remaining->is_default);
    }

    public function testDeleteEmptyIdThrows(): void
    {
        $this->expectException(BusinessException::class);
        UserAddressLogic::delete(['id' => []]);
    }

    public function testMineReturnsOwnOnly(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $this->makeAddress((int) $user->id);
        $this->makeAddress((int) $other->id);

        $mine = UserAddressLogic::mine((int) $user->id);

        $this->assertSame(1, $mine['count']);
        foreach ($mine['lists'] as $row) {
            $this->assertSame((int) $user->id, (int) $row['user_id']);
        }
    }

    public function testListsReturnsUsernameFlattened(): void
    {
        $user = $this->makeUser();
        $this->makeAddress((int) $user->id, ['consignee' => '列表命中']);

        $result = (new UserAddressLogic())->lists(['consignee' => '列表命中']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('username', $result['lists'][0]);
    }

    public function testListsFilterByRegion(): void
    {
        $user = $this->makeUser();
        $this->makeAddress((int) $user->id, ['district' => '天河区', 'consignee' => '区域命中']);
        $this->makeAddress((int) $user->id, ['district' => '越秀区', 'consignee' => '区域未命中']);

        $result = (new UserAddressLogic())->lists(['region' => '天河']);

        $names = array_column($result['lists'], 'consignee');
        $this->assertContains('区域命中', $names);
        $this->assertNotContains('区域未命中', $names);
    }

    public function testDetailReturnsUsername(): void
    {
        $user = $this->makeUser();
        $addr = $this->makeAddress((int) $user->id);

        $detail = UserAddressLogic::detail(['id' => $addr->id]);

        $this->assertSame($user->username, $detail['username']);
        $this->assertArrayHasKey('region_desc', $detail);
    }

    public function testStatReturnsCounts(): void
    {
        $stat = UserAddressLogic::stat();

        $this->assertArrayHasKey('total', $stat);
        $this->assertArrayHasKey('owners', $stat);
        $this->assertArrayHasKey('no_address', $stat);
        $this->assertArrayHasKey('defaults', $stat);
    }
}
