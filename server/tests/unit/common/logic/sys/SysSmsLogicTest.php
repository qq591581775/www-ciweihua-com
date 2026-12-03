<?php

declare(strict_types=1);

namespace tests\unit\common\logic\sys;

use app\common\enum\sys\SmsSceneEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysConfigLogic;
use app\common\logic\sys\SysSmsLogic;
use app\common\model\sys\SysSmsLog;
use think\facade\Cache;
use tests\TestCase;

/**
 * 短信逻辑测试：配置读写（密钥打码 / 校验 / 模板过滤）+ 日志（列表 / 删除 / 清空）+ 发码（落库 / 频控 / 校验）
 *
 * 统一走 log 调试通道，不真实发送。sys_sms_log 表已建齐，日志与发码分支可完整覆盖；
 * 发码后的缓存键在本用例内清理，避免「60 秒一条」限制跨用例生效。
 */
class SysSmsLogicTest extends TestCase
{
    /**
     * CI 与本地测试统一走 log 调试通道，避免依赖真实短信模板配置。
     */
    protected function setUp(): void
    {
        parent::setUp();
        SysConfigLogic::set('sms', 'default', 'log');
        SysConfigLogic::set('sms', 'templates', []);
    }

    /**
     * 每次发码后清理缓存，避免频控跨用例污染
     */
    private function clearCodeCache(string $mobile, string $scene): void
    {
        Cache::delete('sms:code:' . $scene . ':' . $mobile);
        Cache::delete('sms:interval:' . $scene . ':' . $mobile);
        Cache::delete('sms:day:' . date('Ymd') . ':' . $mobile);
        Cache::delete('sms:error:' . $scene . ':' . $mobile);
    }

    /** 唯一手机号 */
    private function makeMobile(): string
    {
        return '139' . mt_rand(10000000, 99999999);
    }

    /**
     * 恢复短信配置为出厂值
     *
     * setConfig 会经 SysConfigLogic::set 同步进程内 config() 快照，事务回滚不会还原它，
     * 所以统一用 set 恢复；DB 写入由 tearDown 回滚，不落盘。
     */
    private function restoreFactorySms(): void
    {
        SysConfigLogic::set('sms', 'default', 'log');
        SysConfigLogic::set('sms', 'sign', 'Movesay');
        SysConfigLogic::set('sms', 'templates', []);
        SysConfigLogic::set('sms', 'aliyun', []);
        SysConfigLogic::set('sms', 'tencent', []);
        SysConfigLogic::set('sms', 'yunpian', []);
    }

    /** 造一条日志 */
    private function makeLog(array $overrides = []): SysSmsLog
    {
        return SysSmsLog::create(array_merge([
            'mobile'      => $this->makeMobile(),
            'scene'       => SmsSceneEnum::LOGIN->value,
            'template_id' => 'TMP_1',
            'content'     => '验证码 123456',
            'params'      => '{"code":"123456"}',
            'driver'      => 'log',
            'status'      => 1,
            'result'      => 'ok',
        ], $overrides));
    }

    /**
     * 读取配置：密钥打码、场景与通道下拉齐备
     */
    public function testGetConfig(): void
    {
        $config = SysSmsLogic::getConfig();

        $this->assertArrayHasKey('default', $config);
        $this->assertArrayHasKey('sign', $config);
        $this->assertArrayHasKey('templates', $config);
        $this->assertArrayHasKey('scenes', $config);
        $this->assertArrayHasKey('drivers', $config);
        // 密钥键存在即可（初始未配置为空串，配置过为打码串，两种都合法）
        $this->assertArrayHasKey('access_key_secret', $config['aliyun']);
        $this->assertArrayHasKey('access_key_id', $config['aliyun']);
        $this->assertArrayHasKey('region_id', $config['aliyun']);
        $this->assertArrayHasKey('secret_id', $config['tencent']);
        $this->assertArrayHasKey('secret_key', $config['tencent']);
        $this->assertArrayHasKey('sdk_app_id', $config['tencent']);
        $this->assertArrayHasKey('region', $config['tencent']);
        // 有值即打码串（不会回显明文）
        $this->assertNotSame('REAL_SECRET', $config['aliyun']['access_key_secret']);
    }

    /**
     * 保存配置：未知通道被拦
     */
    public function testSetConfigUnknownDriverThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的短信通道');

        SysSmsLogic::setConfig(['default' => 'nope']);
    }

    /**
     * 保存配置：空签名被拦
     */
    public function testSetConfigEmptySignThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('请填写短信签名');

        SysSmsLogic::setConfig(['default' => 'log', 'sign' => '   ']);
    }

    /**
     * 保存配置：合法保存，未知场景模板被过滤，打码密钥沿用旧值
     */
    public function testSetConfigSaves(): void
    {
        try {
            SysSmsLogic::setConfig([
                'default'   => 'log',
                'sign'      => '测试签名',
                'templates' => [
                    'YZMDL' => 'TMP_001',
                    'BAD'   => 'TMP_X',
                    'NONE'  => '',
                ],
                'aliyun'  => [
                    'access_key_id'     => 'AKID1',
                    'access_key_secret' => '',
                    'region_id'         => 'cn-shanghai',
                ],
                'tencent' => [
                    'secret_id'  => 'SID1',
                    'secret_key' => '',
                    'sdk_app_id' => 'APP1',
                    'region'     => 'ap-beijing',
                ],
            ]);

            $saved = SysSmsLogic::getConfig();
            $this->assertSame('测试签名', $saved['sign']);
            $templates = (array) $saved['templates'];
            $this->assertArrayHasKey('YZMDL', $templates);
            $this->assertSame('TMP_001', $templates['YZMDL']);
            $this->assertArrayNotHasKey('BAD', $templates);
            $this->assertArrayNotHasKey('NONE', $templates);
            $this->assertSame('AKID1', $saved['aliyun']['access_key_id']);
            $this->assertSame('cn-shanghai', $saved['aliyun']['region_id']);
            $this->assertSame('SID1', $saved['tencent']['secret_id']);
            $this->assertSame('APP1', $saved['tencent']['sdk_app_id']);
            $this->assertSame('ap-beijing', $saved['tencent']['region']);
        } finally {
            $this->restoreFactorySms();
        }
    }

    /**
     * 保存配置：提交打码串视为未修改，沿用旧值
     */
    public function testSetConfigKeepsMaskedSecret(): void
    {
        try {
            // 先写入一个真实密钥
            SysSmsLogic::setConfig([
                'default' => 'aliyun',
                'sign'    => '签名A',
                'templates' => [],
                'aliyun'  => ['access_key_id' => 'AKID2', 'access_key_secret' => 'REAL_SECRET', 'region_id' => 'cn-hangzhou'],
            ]);
            $this->assertSame('******', SysSmsLogic::getConfig()['aliyun']['access_key_secret']);

            // 再提交打码串，密钥应沿用 REAL_SECRET
            SysSmsLogic::setConfig([
                'default' => 'aliyun',
                'sign'    => '签名B',
                'templates' => [],
                'aliyun'  => ['access_key_id' => 'AKID2', 'access_key_secret' => '******', 'region_id' => 'cn-hangzhou'],
            ]);
            $config = SysSmsLogic::getConfig();
            $this->assertSame('******', $config['aliyun']['access_key_secret']);
            $this->assertSame('签名B', $config['sign']);
        } finally {
            $this->restoreFactorySms();
        }
    }

    /**
     * 测试发送：log 通道落一条日志并返回通道标识
     */
    public function testTestSendLogsRow(): void
    {
        $mobile = $this->makeMobile();

        $result = SysSmsLogic::test(['mobile' => $mobile]);

        $this->assertSame('log', $result['driver']);
        $log = SysSmsLog::where('mobile', $mobile)->find();
        $this->assertNotNull($log);
        $this->assertSame(SmsSceneEnum::TEST->value, $log->scene);
        $this->assertSame(1, (int) $log->status);
    }

    /**
     * 发送验证码：成功落库 + 返回有效期与间隔
     */
    public function testSendCodeLogsRow(): void
    {
        $mobile = $this->makeMobile();
        $scene  = SmsSceneEnum::LOGIN->value;

        try {
            $result = SysSmsLogic::sendCode(['mobile' => $mobile, 'scene' => $scene]);

            $this->assertSame(300, $result['expire']);
            $this->assertSame(60, $result['interval']);
            $this->assertSame(1, (int) SysSmsLog::where('mobile', $mobile)->value('status'));
        } finally {
            $this->clearCodeCache($mobile, $scene);
        }
    }

    /**
     * 发送验证码：未知场景被拦
     */
    public function testSendCodeUnknownSceneThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('未知的短信场景');

        SysSmsLogic::sendCode(['mobile' => $this->makeMobile(), 'scene' => 'NOPE']);
    }

    /**
     * 发送验证码：手机号非法被拦
     */
    public function testSendCodeInvalidMobileThrows(): void
    {
        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('请输入正确的手机号');

        SysSmsLogic::sendCode(['mobile' => '123', 'scene' => SmsSceneEnum::LOGIN->value]);
    }

    /**
     * 发送验证码：60 秒内重复发送被频控拦下
     */
    public function testSendCodeIntervalThrows(): void
    {
        $mobile = $this->makeMobile();
        $scene  = SmsSceneEnum::LOGIN->value;

        try {
            SysSmsLogic::sendCode(['mobile' => $mobile, 'scene' => $scene]);

            $this->expectException(BusinessException::class);
            $this->expectExceptionMessage('验证码已发送');
            SysSmsLogic::sendCode(['mobile' => $mobile, 'scene' => $scene]);
        } finally {
            $this->clearCodeCache($mobile, $scene);
        }
    }

    /**
     * 日志列表：按手机号过滤，带场景/通道/状态虚拟字段
     */
    public function testListsFiltersByMobile(): void
    {
        $log = $this->makeLog(['mobile' => '13700137000', 'scene' => SmsSceneEnum::LOGIN->value]);
        $this->makeLog(['mobile' => '13600136000']);

        $result = (new SysSmsLogic())->lists(['mobile' => '13700137000']);

        $this->assertSame(1, $result['count']);
        $item = $result['lists'][0];
        $this->assertSame('登录验证码', $item['scene_desc']);
        $this->assertSame('调试通道（不真实发送，验证码写日志）', $item['driver_desc']);
        $this->assertSame('成功', $item['status_desc']);
        $this->assertArrayHasKey('status_color', $item);
        $this->assertSame((int) $log->id, (int) $item['id']);
    }

    /**
     * 日志列表：按状态与通道过滤
     */
    public function testListsFiltersByStatusAndDriver(): void
    {
        $this->makeLog(['mobile' => '13500135000', 'status' => 0, 'driver' => 'log']);
        $this->makeLog(['mobile' => '13400134000', 'status' => 1, 'driver' => 'log']);

        $result = (new SysSmsLogic())->lists(['status' => 0, 'driver' => 'log']);
        $this->assertSame(1, $result['count']);
        $this->assertSame('失败', $result['lists'][0]['status_desc']);
    }

    /**
     * 删除日志：单条物理删除；空 id 抛「参数错误」
     */
    public function testDelete(): void
    {
        $log = $this->makeLog();
        $id  = (int) $log->id;

        SysSmsLogic::delete(['id' => $id]);
        $this->assertNull(SysSmsLog::find($id));

        $this->expectException(BusinessException::class);
        $this->expectExceptionMessage('参数错误');
        SysSmsLogic::delete(['id' => 0]);
    }

    /**
     * 删除日志：批量 id
     */
    public function testDeleteBatch(): void
    {
        $a = $this->makeLog();
        $b = $this->makeLog();

        SysSmsLogic::delete(['id' => [(int) $a->id, (int) $b->id]]);

        $this->assertNull(SysSmsLog::find((int) $a->id));
        $this->assertNull(SysSmsLog::find((int) $b->id));
    }

    /**
     * 清空日志
     */
    public function testClear(): void
    {
        $this->makeLog();

        $this->assertTrue(SysSmsLogic::clear());
        $this->assertSame(0, SysSmsLog::count());
    }
}
