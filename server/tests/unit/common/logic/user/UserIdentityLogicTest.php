<?php

declare(strict_types=1);

namespace tests\unit\common\logic\user;

use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserSexEnum;
use app\common\exception\BusinessException;
use app\common\logic\user\UserIdentityLogic;
use app\common\model\user\User;
use app\common\model\user\UserIdentity;
use tests\TestCase;

/**
 * 用户实名认证逻辑测试
 *
 * 有效身份证样例：11010519491231002X（北京朝阳，1949-12-31；第 17 位 2 为偶数，推得性别女）
 */
class UserIdentityLogicTest extends TestCase
{
    private const ID_CARD = '11010519491231002X';

    private function makeUser(): User
    {
        return User::create([
            'sn'       => 'U' . mt_rand(10000000, 99999999),
            'username' => 'id_' . substr(uniqid(), -6),
            // user.nickname 唯一索引：同一测试里建多个用户必须各用不同昵称
            'nickname' => '实名用户' . substr(uniqid(), -6),
            'password' => create_password('123456'),
            'terminal' => 'web',
            'status'   => 1,
        ]);
    }

    private function makeIdentity(int $userId, array $extra = []): UserIdentity
    {
        return UserIdentity::create(array_merge([
            'user_id'   => $userId,
            'name'      => '张三',
            'id_card'   => self::ID_CARD,
            'sex'       => UserSexEnum::MEN->value,
            'birthday'  => '1949-12-31',
            'province'  => '北京市',
            'city'      => '北京市',
            'district'  => '朝阳区',
            'status'    => UserIdentityStatusEnum::PENDING->value,
            'front_image' => '',
            'back_image'  => '',
            'face_image'  => '',
        ], $extra));
    }

    public function testSetSelfCreatesNew(): void
    {
        $user = $this->makeUser();

        $result = UserIdentityLogic::setSelf((int) $user->id, [
            'name'    => '李四',
            'id_card' => self::ID_CARD,
        ]);

        $this->assertTrue($result);
        $row = UserIdentity::where('user_id', $user->id)->findOrEmpty();
        $this->assertFalse($row->isEmpty());
        $this->assertSame('李四', $row->name);
        $this->assertSame(UserSexEnum::WOMAN->value, (int) $row->sex);
        $this->assertSame('1949-12-31', $row->birthday);
        $this->assertSame(UserIdentityStatusEnum::PENDING->value, (int) $row->status);
        $this->assertSame('北京市', $row->province);
    }

    public function testSetSelfInvalidIdCardThrows(): void
    {
        $user = $this->makeUser();

        $this->expectException(BusinessException::class);
        UserIdentityLogic::setSelf((int) $user->id, [
            'name'    => '李四',
            'id_card' => '12345',
        ]);
    }

    public function testSetSelfInvalidBirthdayThrows(): void
    {
        $user = $this->makeUser();

        // 第 7-14 位出生日期无效：月份 13（checkdate 校验月份 01-12）
        $this->expectException(BusinessException::class);
        UserIdentityLogic::setSelf((int) $user->id, [
            'name'    => '李四',
            'id_card' => '11010519991331999X',
        ]);
    }

    public function testSetSelfUpdatesExistingWhenPending(): void
    {
        $user = $this->makeUser();
        $this->makeIdentity((int) $user->id, ['name' => '旧名']);

        UserIdentityLogic::setSelf((int) $user->id, [
            'name'    => '新名',
            'id_card' => self::ID_CARD,
        ]);

        $row = UserIdentity::where('user_id', $user->id)->findOrEmpty();
        $this->assertSame('新名', $row->name);
        $this->assertSame(1, UserIdentity::where('user_id', $user->id)->count(), '应更新而非新增');
    }

    public function testSetSelfRejectsWhenVerified(): void
    {
        $user = $this->makeUser();
        $this->makeIdentity((int) $user->id, ['status' => UserIdentityStatusEnum::VERIFIED->value]);

        $this->expectException(BusinessException::class);
        UserIdentityLogic::setSelf((int) $user->id, [
            'name'    => '新名',
            'id_card' => self::ID_CARD,
        ]);
    }

    public function testSetSelfRejectsIdCardUsedByOtherVerified(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();
        $this->makeIdentity((int) $userA->id, ['status' => UserIdentityStatusEnum::VERIFIED->value]);

        $this->expectException(BusinessException::class);
        UserIdentityLogic::setSelf((int) $userB->id, [
            'name'    => '李四',
            'id_card' => self::ID_CARD,
        ]);
    }

    public function testSelfInfoReturnsOwnRow(): void
    {
        $user = $this->makeUser();
        $this->makeIdentity((int) $user->id, ['name' => '本人实名']);

        $info = UserIdentityLogic::selfInfo((int) $user->id);

        $this->assertSame('本人实名', $info['name']);
        $this->assertArrayHasKey('status_desc', $info);
    }

    public function testSelfInfoEmptyWhenNone(): void
    {
        $this->assertSame([], UserIdentityLogic::selfInfo(999999));
    }

    public function testAuditApproves(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id);

        $result = UserIdentityLogic::audit([
            'id'     => $row->id,
            'status' => UserIdentityStatusEnum::VERIFIED->value,
        ]);

        $this->assertTrue($result);
        $this->assertSame(UserIdentityStatusEnum::VERIFIED->value, (int) UserIdentity::find($row->id)->status);
    }

    public function testAuditRejectRequiresReason(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id);

        $this->expectException(BusinessException::class);
        UserIdentityLogic::audit([
            'id'     => $row->id,
            'status' => UserIdentityStatusEnum::REJECTED->value,
        ]);
    }

    public function testAuditRejectWithReason(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id);

        UserIdentityLogic::audit([
            'id'           => $row->id,
            'status'       => UserIdentityStatusEnum::REJECTED->value,
            'reject_reason' => '照片不清晰',
        ]);

        $updated = UserIdentity::find($row->id);
        $this->assertSame(UserIdentityStatusEnum::REJECTED->value, (int) $updated->status);
        $this->assertSame('照片不清晰', $updated->reject_reason);
    }

    public function testAuditMissingThrows(): void
    {
        $this->expectException(BusinessException::class);
        UserIdentityLogic::audit(['id' => 999999, 'status' => UserIdentityStatusEnum::VERIFIED->value]);
    }

    public function testAuditUpdatesAuditFields(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id);

        UserIdentityLogic::audit([
            'id'             => $row->id,
            'status'         => UserIdentityStatusEnum::VERIFIED->value,
            'nation'         => '汉',
            'issue_authority' => '北京市公安局',
        ]);

        $updated = UserIdentity::find($row->id);
        $this->assertSame('汉', $updated->nation);
        $this->assertSame('北京市公安局', $updated->issue_authority);
    }

    public function testDeleteRemovesHard(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id);

        UserIdentityLogic::delete(['id' => [$row->id]]);

        $this->assertNull(UserIdentity::find($row->id));
    }

    public function testDeleteEmptyThrows(): void
    {
        $this->expectException(BusinessException::class);
        UserIdentityLogic::delete(['id' => []]);
    }

    public function testDetailReturnsUsernameFlattened(): void
    {
        $user = $this->makeUser();
        $row  = $this->makeIdentity((int) $user->id, ['name' => '详情命中']);

        $detail = UserIdentityLogic::detail(['id' => $row->id]);

        $this->assertSame($user->username, $detail['username']);
        $this->assertSame('详情命中', $detail['name']);
    }

    public function testDetailMissingReturnsEmpty(): void
    {
        $this->assertSame([], UserIdentityLogic::detail(['id' => 999999]));
    }

    public function testListsReturnsExtendCounts(): void
    {
        $user = $this->makeUser();
        $this->makeIdentity((int) $user->id, ['name' => '列表命中']);

        $result = (new UserIdentityLogic())->lists(['name' => '列表命中']);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertArrayHasKey('extend', $result);
        $this->assertArrayHasKey('total', $result['extend']);
    }

    public function testListsFilterByUserNameKeyword(): void
    {
        $user = $this->makeUser();
        $this->makeIdentity((int) $user->id);

        $result = (new UserIdentityLogic())->lists(['user_name' => $user->username]);

        $this->assertGreaterThanOrEqual(1, $result['count']);
        $this->assertSame($user->username, $result['lists'][0]['username']);
    }

    public function testRegionOptionsReturnsProvinces(): void
    {
        $options = UserIdentityLogic::regionOptions();

        $this->assertNotEmpty($options);
        $this->assertArrayHasKey('value', $options[0]);
        $this->assertArrayHasKey('children', $options[0]);
    }
}
