<?php

declare(strict_types=1);

namespace app\common\service\mail;

use app\common\enum\sys\MailSceneEnum;
use app\common\exception\BusinessException;
use app\common\model\sys\SysMailLog;
use app\common\service\mail\engine\Debug;
use app\common\service\mail\engine\Mailgun;
use app\common\service\mail\engine\SendCloud;
use app\common\service\mail\engine\Smtp;
use app\common\service\support\CoreConfig;
use app\common\service\support\DriverRegistry;
use app\common\service\support\SecretMask;
use think\facade\Cache;

/**
 * 邮件服务（发送 / 验证码 / 日志）.
 *
 * 配置落在 sys_config（type=mail）：
 *   mail.driver  smtp | log（log 为调试通道，只记录不投递）
 *   mail.host / port / user / pass / secure(ssl|tls|'') / from / from_name / timeout
 *
 * 与短信一样带「60 秒一条 / 每天 10 封 / 错 5 次作废」的限制，
 * 验证码存缓存，校验通过即失效。
 */
class MailService
{
    /** 验证码有效期（秒） */
    public const CODE_EXPIRE = 300;

    /** 同一邮箱两封之间的最小间隔（秒） */
    public const SEND_INTERVAL = 60;

    /** 允许的最大校验失败次数 */
    public const MAX_ERROR = 5;

    /** 同一邮箱每天最多发送封数 */
    public const DAILY_LIMIT = 10;

    /** @var array<string,array{0:class-string,1:string}> */
    private const DRIVERS = [
        'log'       => [Debug::class, '调试通道'],
        'smtp'      => [Smtp::class, 'SMTP'],
        'sendcloud' => [SendCloud::class, 'SendCloud'],
        'mailgun'   => [Mailgun::class, 'Mailgun'],
    ];

    /**
     * 注册内建通道（幂等）
     */
    public static function boot(): void
    {
        $pending = [];
        foreach (self::DRIVERS as $name => [$class, $label]) {
            if (!DriverRegistry::has('mail', $name)) {
                $pending[$name] = [$class, $label];
            }
        }
        if (!empty($pending)) {
            DriverRegistry::registerMany('mail', $pending);
        }
    }

    /**
     * 当前邮件配置（SMTP 字段保持顶层，API 通道各自一组）
     *
     * @return array<string,mixed>
     */
    public static function config(): array
    {
        self::boot();
        $data = [
            'driver'    => (string) (CoreConfig::get('mail', 'driver', 'log') ?: 'log'),
            'host'      => (string) (CoreConfig::get('mail', 'host', '') ?: ''),
            'port'      => (int) CoreConfig::get('mail', 'port', 465),
            'user'      => (string) (CoreConfig::get('mail', 'user', '') ?: ''),
            'pass'      => (string) (CoreConfig::get('mail', 'pass', '') ?: ''),
            'secure'    => (string) (CoreConfig::get('mail', 'secure', 'ssl') ?: ''),
            'from'      => (string) (CoreConfig::get('mail', 'from', '') ?: ''),
            'from_name' => (string) (CoreConfig::get('mail', 'from_name', (string) config('site.name')) ?: ''),
            'timeout'   => (int) CoreConfig::get('mail', 'timeout', 10),
            'sendcloud' => CoreConfig::engine('mail', 'sendcloud', [
                'api_user' => '', 'api_key' => '', 'from' => '', 'from_name' => '', 'timeout' => 10,
            ]),
            'mailgun'   => CoreConfig::engine('mail', 'mailgun', [
                'domain' => '', 'api_key' => '', 'from' => '', 'endpoint' => 'https://api.mailgun.net', 'timeout' => 10,
            ]),
        ];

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
        $driver = (string) ($input['driver'] ?? 'log');
        if (!DriverRegistry::has('mail', $driver)) {
            throw new BusinessException('未知的邮件通道：' . $driver);
        }

        $old      = self::config();
        $resolved = SecretMask::resolveConfig($input, $old, self::secretPaths());

        $values = [
            'driver'    => $driver,
            'host'      => (string) ($resolved['host'] ?? ''),
            'port'      => (int) ($resolved['port'] ?? 465),
            'user'      => (string) ($resolved['user'] ?? ''),
            'pass'      => (string) ($resolved['pass'] ?? ''),
            'secure'    => (string) ($resolved['secure'] ?? ''),
            'from'      => (string) ($resolved['from'] ?? ''),
            'from_name' => (string) ($resolved['from_name'] ?? ''),
            'timeout'   => (int) ($resolved['timeout'] ?? 10),
        ];

        foreach (['sendcloud', 'mailgun'] as $name) {
            $item = $resolved[$name] ?? [];
            $values[$name] = is_array($item) ? $item : [];
        }

        CoreConfig::setMany('mail', $values);

        return true;
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        self::boot();

        return DriverRegistry::options('mail');
    }

    /** 测试发送（供集成中心调用） */
    public static function test(string $to): void
    {
        self::send($to, '【' . (string) config('site.name') . '】测试邮件', '<p>邮件通道配置正常。</p>', 'test', '测试邮件');
    }

    /** @return array<int,string> 需要打码/还原的密钥路径 */
    private static function secretPaths(): array
    {
        return ['pass', 'sendcloud.api_key', 'mailgun.api_key'];
    }

    /**
     * 发送验证码邮件
     *
     * @return array{expire: int, interval: int}
     *
     * @throws BusinessException
     */
    public static function sendCode(string $email, string $scene): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessException('请输入正确的邮箱地址');
        }

        $intervalKey = self::cacheKey('interval', $scene, $email);
        if (Cache::get($intervalKey)) {
            throw new BusinessException('验证码已发送，请 ' . self::SEND_INTERVAL . ' 秒后再试');
        }

        $dayKey = 'mail:day:' . date('Ymd') . ':' . $email;
        if ((int) Cache::get($dayKey) >= self::DAILY_LIMIT) {
            throw new BusinessException('该邮箱今日验证码发送次数已达上限');
        }

        $code    = (string) random_int(100000, 999999);
        $site    = (string) config('site.name', '');
        $minutes = (int) (self::CODE_EXPIRE / 60);
        $sceneName = MailSceneEnum::tryFrom($scene)?->desc() ?? '验证';
        $html    = '<p>您好：</p>'
            . '<p>您正在' . $site . '进行「' . $sceneName . '」，验证码为：</p>'
            . '<p style="font-size:24px;font-weight:bold;letter-spacing:4px">' . $code . '</p>'
            . '<p>' . $minutes . ' 分钟内有效。若非本人操作，请忽略本邮件。</p>';

        self::send($email, '【' . $site . '】' . $sceneName . '验证码', $html, $scene, '验证码 ' . $code);

        Cache::set(self::cacheKey('code', $scene, $email), $code, self::CODE_EXPIRE);
        Cache::set($intervalKey, 1, self::SEND_INTERVAL);
        Cache::set($dayKey, (int) Cache::get($dayKey) + 1, 86400);
        Cache::delete(self::cacheKey('error', $scene, $email));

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
    public static function verifyCode(string $email, string $scene, string $code): bool
    {
        $codeKey = self::cacheKey('code', $scene, $email);
        $cached  = (string) Cache::get($codeKey);

        if ('' === $cached) {
            throw new BusinessException('验证码已失效，请重新获取');
        }
        if (!hash_equals($cached, trim($code))) {
            $errorKey = self::cacheKey('error', $scene, $email);
            $errors   = (int) Cache::get($errorKey) + 1;
            Cache::set($errorKey, $errors, self::CODE_EXPIRE);

            if ($errors >= self::MAX_ERROR) {
                Cache::delete($codeKey);
                throw new BusinessException('验证码错误次数过多，请重新获取');
            }

            throw new BusinessException('验证码错误');
        }

        Cache::delete($codeKey);
        Cache::delete(self::cacheKey('error', $scene, $email));

        return true;
    }

    /**
     * 发一封邮件
     *
     * @param string $to      收件人
     * @param string $subject 主题
     * @param string $html    HTML 正文
     * @param string $scene   场景（仅用于日志归类）
     * @param string $content 日志摘要（正文可能很长，这里存一行）
     *
     * @throws BusinessException
     */
    public static function send(
        string $to,
        string $subject,
        string $html,
        string $scene = MailSceneEnum::TEST->value,
        string $content = ''
    ): void {
        $config = self::config();
        $driver = self::makeDriver($config);

        $ok  = $driver->send($to, $subject, $html);
        $row = [
            'email'   => $to,
            'scene'   => $scene,
            'subject' => $subject,
            'content' => mb_substr($content !== '' ? $content : strip_tags($html), 0, 400),
            'driver'  => $config['driver'],
            'status'  => $ok ? 1 : 0,
            'result'  => $ok ? $driver->getResponse() : $driver->getError(),
            'ip'      => (string) request()->ip(),
        ];

        try {
            SysMailLog::create($row);
        } catch (\Throwable $e) {
            trace('[mail] 写入发送日志失败：' . $e->getMessage(), 'error');
        }

        if (!$ok) {
            throw new BusinessException($driver->getError() ?: '邮件发送失败');
        }
    }

    /**
     * 按配置造驱动
     *
     * @throws BusinessException
     */
    private static function makeDriver(array $config): MailDriver
    {
        self::boot();
        $name = (string) $config['driver'];
        $engineConfig = 'smtp' === $name ? $config : (array) ($config[$name] ?? []);
        $driver = DriverRegistry::make('mail', $name, $engineConfig);
        if (!$driver instanceof MailDriver) {
            throw new BusinessException('邮件通道未实现驱动契约：' . $name);
        }

        return $driver;
    }

    /**
     * 缓存键
     */
    private static function cacheKey(string $type, string $scene, string $email): string
    {
        return 'mail:' . $type . ':' . $scene . ':' . md5(strtolower($email));
    }
}
