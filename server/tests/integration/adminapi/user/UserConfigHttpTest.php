<?php

declare(strict_types=1);

namespace tests\integration\adminapi\user;

use tests\HttpTestCase;

/**
 * 用户配置控制器集成测试
 *
 * 验证用户配置已从 sys.config 拆到 user.config，路由能命中独立控制器。
 */
class UserConfigHttpTest extends HttpTestCase
{
    public function testGetUserConfig(): void
    {
        $response = $this->get('/adminapi/user.config/user');

        $this->assertSuccess($response);
        $this->assertArrayHasKey('user_avatar', $response['data']);
        $this->assertArrayHasKey('gift_score', $response['data']);
        $this->assertArrayHasKey('coerce_mobile', $response['data']);
        $this->assertArrayHasKey('login_agreement', $response['data']);
    }

    public function testSetUserConfigRejectsInvalidValue(): void
    {
        $response = $this->post('/adminapi/user.config/setUser', [
            'coerce_mobile' => 9,
        ]);

        $this->assertFailed($response);
    }
}
