<?php

declare(strict_types=1);

namespace app\common\service\sms;

use app\common\enum\sys\SmsSceneEnum;
use app\common\exception\BusinessException;
use app\common\model\sys\SysSmsLog;
use app\common\service\sms\engine\Aliyun;
use app\common\service\sms\engine\Debug;
use app\common\service\sms\engine\Tencent;
use app\common\service\sms\engine\Yunpian;
use app\common\service\support\CoreConfig;
use app\common\service\support\DriverRegistry;
use app\common\service\support\SecretMask;
use think\facade\Cache;

/**
 * 短信服务（发送 / 验证码 / 日志）.
 *
 * 配置全部落在 sys_config（type=sms），换通道不用改代码：
 *   sms.default    log | aliyun | tencent（log 为调试通道，不真发，只记录）
 *   sms.sign       短信签名
 *   sms.templates  {"场景码": "通道模板ID"}
 *   sms.aliyun     {access_key_id, access_key_secret, region_id}
 *   sms.tencent    {secret_id, secret_key, sdk_app_id, region}
 *
 * 验证码存在缓存里（文件/Redis 都行），校验通过即失效，
 * 同时限制「60 秒一条」「单号每天 10 条」「错 5 次作废」，避免被刷。
 */
class SmsService
{
    /** 验证码有效期（秒） */
    public const CODE_EXPIRE = 300;

    /** 同一手机号两条之间的最小间隔（秒） */
    public const SEND_INTERVAL = 60;

    /** 允许的最大校验失败次数，超过即作废 */
    public const MAX_ERROR = 5;

    /** 同一手机号每天最多发送条数 */
    public const DAILY_LIMIT = 10;

    /** @var array<string,array{0:class-string,1:string,2:array<string,string>}> */
    private const DRIVERS = [
        'log'     => [Debug::class, '调试通道', []],
        'aliyun'  => [Aliyun::class, '阿里云短信', ['access_key_id' => '', 'access_key_secret' => '', 'region_id' => 'cn-hangzhou']],
        'tencent' => [Tencent::class, '腾讯云短信', ['secret_id' => '', 'secret_key' => '', 'sdk_app_id' => '', 'region' => 'ap-guangzhou']],
        'yunpian' => [Yunpian::class, '云片短信', ['apikey' => '']],
    ];

    /**
     * 注册内建通道（幂等）
     */
    public static function boot(): void
    {
        $pending = [];
        foreach (self::DRIVERS as $name => [$class, $label]) {
            if (!DriverRegistry::has('sms', $name)) {
                $pending[$name] = [$class, $label];
            }
        }
        if (!empty($pending)) {
            DriverRegistry::registerMany('sms', $pending);
        }
    }

    /**
     * 当前短信配置（含各通道原始配置）
     *
     * @return array<string,mixed>
     */
    public static function config(): array
    {
        self::boot();
        $data = [
            'default'   => (string) (CoreConfig::get('sms', 'default', 'log') ?: 'log'),
            'sign'      => (string) (CoreConfig::get('sms', 'sign', (string) config('site.name')) ?: ''),
            'templates' => (array) (CoreConfig::get('sms', 'templates', []) ?: []),
        ];
        foreach (self::DRIVERS as $name => [, , $defaults]) {
            $data[$name] = CoreConfig::engine('sms', $name, $defaults);
        }

        return $data;
    }

    /**
     * 后台读取配置（密钥打码）
     *
     * @return array<string,mixed>
     */
    public static function getConfig(): array
    {
        return SecretMask::maskConfig(self::config(), self::secretPaths());
    }

    /**
     * 后台保存配置
     *
     * @param array<string,mixed> $input
     */
    public static function setConfig(array $input): bool
    {
        self::boot();
        $default = (string) ($input['default'] ?? 'log');
        if (!DriverRegistry::has('sms', $default)) {
            throw new BusinessException('未知的短信通道：' . $default);
        }

        $old     = self::config();
        $paths   = self::secretPaths();
        $resolved = SecretMask::resolveConfig($input, $old, $paths);
        $values   = [
            'default' => $default,
            'sign'    => (string) ($resolved['sign'] ?? ''),
        ];

        $templates = $resolved['templates'] ?? [];
        if (is_string($templates)) {
            $templates = json_decode($templates, true) ?: [];
        }
        $values['templates'] = is_array($templates) ? $templates : [];

        foreach (self::DRIVERS as $name => [, , $defaults]) {
            $item = $resolved[$name] ?? [];
            $values[$name] = is_array($item) ? array_merge($defaults, $item) : $defaults;
        }

        CoreConfig::setMany('sms', $values);

        return true;
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        self::boot();

        return DriverRegistry::options('sms');
    }

    /** 测试发送（供集成中心调用） */
    public static function test(string $mobile): void
    {
        self::send($mobile, 'test', ['code' => '123456'], '集成中心测试短信');
    }

    /** @return array<int,string> 需要打码/还原的密钥路径 */
    private static function secretPaths(): array
    {
        return ['aliyun.access_key_secret', 'tencent.secret_key', 'yunpian.apikey'];
    }

    /**
     * 场景对应的通道模板 ID
     */
    public static function templateId(string $scene, ?array $config = null): string
    {
        $config = $config ?? self::config();

        return (string) ($config['templates'][$scene] ?? '');
    }

    /**
     * 发送验证码
     *
     * @param string $mobile 手机号
     * @param string $scene  场景码（见 SmsSceneEnum）
     *
     * @return array{expire: int, interval: int}
     *
     * @throws BusinessException
     */
    public static function sendCode(string $mobile, string $scene): array
    {
        if (!preg_match('/^1[3-9]\d{9}$/', $mobile)) {
            throw new BusinessException('请输入正确的手机号');
        }

        $intervalKey = self::cacheKey('interval', $scene, $mobile);
        if (Cache::get($intervalKey)) {
            throw new BusinessException('验证码已发送，请 ' . self::SEND_INTERVAL . ' 秒后再试');
        }

        $dayKey = 'sms:day:' . date('Ymd') . ':' . $mobile;
        if ((int) Cache::get($dayKey) >= self::DAILY_LIMIT) {
            throw new BusinessException('该手机号今日验证码发送次数已达上限');
        }

        $code    = (string) random_int(100000, 999999);
        $content = '验证码 ' . $code . '，' . (int) (self::CODE_EXPIRE / 60) . ' 分钟内有效。';

        self::send($mobile, $scene, ['code' => $code], $content);

        Cache::set(self::cacheKey('code', $scene, $mobile), $code, self::CODE_EXPIRE);
        Cache::set($intervalKey, 1, self::SEND_INTERVAL);
        Cache::set($dayKey, (int) Cache::get($dayKey) + 1, 86400);
        Cache::delete(self::cacheKey('error', $scene, $mobile));

        return [
            'expire'   => self::CODE_EXPIRE,
            'interval' => self::SEND_INTERVAL,
        ];
    }

    /**
     * 校验验证码（通过即失效）
     *
     * @throws BusinessException
     */
    public static function verifyCode(string $mobile, string $scene, string $code): bool
    {
        $codeKey = self::cacheKey('code', $scene, $mobile);
        $cached  = (string) Cache::get($codeKey);

        if ('' === $cached) {
            throw new BusinessException('验证码已失效，请重新获取');
        }
        if (!hash_equals($cached, trim($code))) {
            $errorKey = self::cacheKey('error', $scene, $mobile);
            $errors   = (int) Cache::get($errorKey) + 1;
            Cache::set($errorKey, $errors, self::CODE_EXPIRE);

            if ($errors >= self::MAX_ERROR) {
                Cache::delete($codeKey);
                throw new BusinessException('验证码错误次数过多，请重新获取');
            }

            throw new BusinessException('验证码错误');
        }

        Cache::delete($codeKey);
        Cache::delete(self::cacheKey('error', $scene, $mobile));

        return true;
    }

    /**
     * 发一条短信（不做验证码限制，给通知类消息用）
     *
     * @param string $mobile  手机号
     * @param string $scene   场景码
     * @param array  $params  模板参数
     * @param string $content 日志里记录的内容（真实通道以模板为准）
     *
     * @throws BusinessException
     */
    public static function send(string $mobile, string $scene, array $params = [], string $content = ''): void
    {
        $config   = self::config();
        $driver   = self::makeDriver($config);
        $template = self::templateId($scene, $config);

        // 调试通道不需要模板；真实通道缺模板等于发不出去，提前给明确提示
        if ('' === $template && 'log' !== $config['default']) {
            throw new BusinessException('未配置「' . (SmsSceneEnum::tryFrom($scene)?->desc() ?? $scene) . '」的短信模板 ID');
        }

        $ok  = $driver->send($mobile, $template, $params);
        $row = [
            'mobile'      => $mobile,
            'scene'       => $scene,
            'template_id' => $template,
            'content'     => $content,
            'params'      => json_encode($params, JSON_UNESCAPED_UNICODE),
            'driver'      => $config['default'],
            'status'      => $ok ? 1 : 0,
            'result'      => $ok ? $driver->getResponse() : $driver->getError(),
            'ip'          => (string) request()->ip(),
        ];

        try {
            SysSmsLog::create($row);
        } catch (\Throwable $e) {
            // 日志写失败不能影响发送结果，记到文件日志即可
            trace('[sms] 写入发送日志失败：' . $e->getMessage(), 'error');
        }

        if (!$ok) {
            throw new BusinessException($driver->getError() ?: '短信发送失败');
        }
    }

    /**
     * 按配置造驱动
     *
     * @throws BusinessException
     */
    private static function makeDriver(array $config): SmsDriver
    {
        self::boot();
        $name         = (string) $config['default'];
        $engineConfig = (array) ($config[$name] ?? []);
        $engineConfig['sign'] = (string) ($config['sign'] ?? '');
        $driver = DriverRegistry::make('sms', $name, $engineConfig);
        if (!$driver instanceof SmsDriver) {
            throw new BusinessException('短信通道未实现驱动契约：' . $name);
        }

        return $driver;
    }

    /**
     * 缓存键
     */
    private static function cacheKey(string $type, string $scene, string $mobile): string
    {
        return 'sms:' . $type . ':' . $scene . ':' . $mobile;
    }
}
