<?php

declare(strict_types=1);

namespace app\common\service\bot;

use app\common\exception\BusinessException;
use app\common\model\sys\SysBotLog;
use app\common\service\bot\engine\DingTalk;
use app\common\service\bot\engine\EntWechat;
use app\common\service\bot\engine\Feishu;
use app\common\service\bot\engine\Telegram;
use app\common\service\support\CoreConfig;
use app\common\service\support\DriverRegistry;
use app\common\service\support\SecretMask;

/**
 * 多平台机器人门面.
 *
 * 配置：sys_config group=bot
 *   - default：默认平台（dingtalk / feishu / entwechat / telegram）
 *   - <platform>：{webhook?, secret?, token?, chat_id?, timeout}
 *
 * 所有平台共用 text / markdown / card 三种消息形态，发送结果写 sys_bot_log。
 */
final class BotManager
{
    /** @var array<string,array{0:class-string,1:string,2:array<string,mixed>}> */
    private const DRIVERS = [
        'dingtalk'  => [DingTalk::class, '钉钉群机器人', ['webhook' => '', 'secret' => '', 'timeout' => 10]],
        'feishu'    => [Feishu::class, '飞书群机器人', ['webhook' => '', 'secret' => '', 'timeout' => 10]],
        'entwechat' => [EntWechat::class, '企业微信群机器人', ['webhook' => '', 'url' => '', 'picurl' => '', 'timeout' => 10]],
        'telegram'  => [Telegram::class, 'Telegram 机器人', ['token' => '', 'chat_id' => '', 'endpoint' => 'https://api.telegram.org', 'timeout' => 10]],
    ];

    /** 注册内建平台（幂等） */
    public static function boot(): void
    {
        $pending = [];
        foreach (self::DRIVERS as $name => [$class, $label]) {
            if (!DriverRegistry::has('bot', $name)) {
                $pending[$name] = [$class, $label];
            }
        }
        if (!empty($pending)) {
            DriverRegistry::registerMany('bot', $pending);
        }
    }

    /**
     * 当前机器人配置
     *
     * @return array<string,mixed>
     */
    public static function config(): array
    {
        self::boot();
        $data = ['default' => (string) (CoreConfig::get('bot', 'default', 'dingtalk') ?: 'dingtalk')];
        foreach (self::DRIVERS as $name => [, , $defaults]) {
            $data[$name] = CoreConfig::engine('bot', $name, $defaults);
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
        $default = (string) ($input['default'] ?? 'dingtalk');
        if (!DriverRegistry::has('bot', $default)) {
            throw new BusinessException('未知的机器人平台：' . $default);
        }

        $resolved = SecretMask::resolveConfig($input, self::config(), self::secretPaths());
        $values   = ['default' => $default];
        foreach (self::DRIVERS as $name => [, , $defaults]) {
            $item = $resolved[$name] ?? [];
            $values[$name] = is_array($item) ? array_merge($defaults, $item) : $defaults;
        }
        CoreConfig::setMany('bot', $values);

        return true;
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        self::boot();

        return DriverRegistry::options('bot');
    }

    /**
     * 发送消息
     *
     * @param string $channel 平台名，空则取默认
     * @param string $content 内容
     * @param string $type    text / markdown / card
     * @param string $title   标题
     *
     * @throws BusinessException
     */
    public static function send(string $channel, string $content, string $type = 'text', string $title = ''): bool
    {
        self::boot();
        $config  = self::config();
        $channel = '' !== $channel ? $channel : (string) $config['default'];
        if (!DriverRegistry::has('bot', $channel)) {
            throw new BusinessException('未知的机器人平台：' . $channel);
        }

        $engineConfig = (array) ($config[$channel] ?? []);
        $driver       = DriverRegistry::make('bot', $channel, $engineConfig);
        if (!$driver instanceof BotDriver) {
            throw new BusinessException('机器人平台未实现驱动契约：' . $channel);
        }

        try {
            $ok = $driver->send($type, $title, $content);
        } catch (\Throwable $e) {
            self::log($channel, $type, $title, $content, false, $e->getMessage());
            throw new BusinessException('机器人发送失败：' . $e->getMessage());
        }

        self::log($channel, $type, $title, $content, $ok, $ok ? $driver->getResponse() : $driver->getError());
        if (!$ok) {
            throw new BusinessException($driver->getError() ?: '机器人发送失败');
        }

        return true;
    }

    /**
     * 测试发送
     *
     * @throws BusinessException
     */
    public static function test(string $channel = ''): void
    {
        self::send($channel, '机器人通道配置正常。', 'text', 'Movesay 测试消息');
    }

    /**
     * 写发送日志（日志失败不阻断发送）
     */
    private static function log(string $channel, string $type, string $title, string $content, bool $ok, string $result): void
    {
        try {
            SysBotLog::create([
                'channel' => $channel,
                'type'    => $type,
                'title'   => mb_substr($title, 0, 200),
                'content' => mb_substr($content, 0, 2000),
                'status'  => $ok ? 1 : 0,
                'result'  => mb_substr($result, 0, 480),
            ]);
        } catch (\Throwable $e) {
            trace('[bot] 写入发送日志失败：' . $e->getMessage(), 'error');
        }
    }

    /** @return array<int,string> */
    private static function secretPaths(): array
    {
        return ['dingtalk.secret', 'feishu.secret', 'telegram.token'];
    }
}
