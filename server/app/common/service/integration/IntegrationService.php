<?php

declare(strict_types=1);

namespace app\common\service\integration;

use app\common\exception\BusinessException;
use app\common\service\bot\BotManager;
use app\common\service\mail\MailService;
use app\common\service\sms\SmsService;
use app\common\service\storage\StorageManager;

/**
 * 集成中心门面.
 *
 * 把云存储 / 短信 / 邮箱 / 机器人四类能力收成同一组
 * options / config / save / test 接口，后台只需一个选项卡。
 */
final class IntegrationService
{
    /** @var array<string,string> */
    private const AREAS = [
        'storage' => '云存储',
        'sms'     => '短信',
        'mail'    => '邮箱',
        'bot'     => '机器人',
    ];

    /**
     * 全部区域与通道选项
     *
     * @return array<string,mixed>
     */
    public static function options(?string $area = null): array
    {
        $areas = self::assertArea($area);
        $result = ['areas' => []];
        foreach ($areas as $key) {
            $result['areas'][$key] = [
                'title'   => self::AREAS[$key],
                'options' => self::driverOptions($key),
            ];
        }

        return $result;
    }

    /**
     * 读取配置（密钥已打码）
     *
     * @return array<string,mixed>
     */
    public static function config(?string $area = null): array
    {
        if (null !== $area && '' !== $area) {
            return [self::assertArea($area)[0] => self::read($area)];
        }

        $result = [];
        foreach (array_keys(self::AREAS) as $key) {
            $result[$key] = self::read($key);
        }

        return $result;
    }

    /**
     * 保存配置
     *
     * @param array<string,mixed> $input
     */
    public static function save(string $area, array $input): bool
    {
        return match (self::assertArea($area)[0]) {
            'storage' => StorageManager::setConfig($input),
            'sms'     => SmsService::setConfig($input),
            'mail'    => MailService::setConfig($input),
            'bot'     => BotManager::setConfig($input),
            default   => throw new BusinessException('未知的集成区域：' . $area),
        };
    }

    /**
     * 连通性测试
     *
     * @param array<string,mixed> $params mobile / email / channel
     *
     * @throws BusinessException
     */
    public static function test(string $area, array $params = []): array
    {
        $area = self::assertArea($area)[0];
        switch ($area) {
            case 'storage':
                $driver = StorageManager::driver();
                $tmp    = tempnam(sys_get_temp_dir(), 'storage_probe_');
                if (false === $tmp) {
                    throw new BusinessException('无法创建临时文件');
                }
                file_put_contents($tmp, 'movesay storage probe ' . date('c'));
                $key = 'probe/' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.txt';
                try {
                    $result = $driver->upload($tmp, $key);
                    $driver->delete($key);
                } finally {
                    @unlink($tmp);
                }

                return ['area' => 'storage', 'driver' => StorageManager::default(), 'probe' => $result];

            case 'sms':
                $mobile = trim((string) ($params['mobile'] ?? ''));
                if ('' === $mobile) {
                    throw new BusinessException('请填写测试手机号');
                }
                SmsService::test($mobile);

                return ['area' => 'sms', 'channel' => SmsService::config()['default']];

            case 'mail':
                $email = trim((string) ($params['email'] ?? ''));
                if ('' === $email) {
                    throw new BusinessException('请填写测试邮箱');
                }
                MailService::test($email);

                return ['area' => 'mail', 'channel' => MailService::config()['driver']];

            default:
                $channel = trim((string) ($params['channel'] ?? ''));
                BotManager::test($channel);

                return ['area' => 'bot', 'channel' => '' !== $channel ? $channel : BotManager::config()['default']];
        }
    }

    /**
     * 读单个区域
     *
     * @return array<string,mixed>
     */
    private static function read(string $area): array
    {
        return match ($area) {
            'storage' => StorageManager::config(),
            'sms'     => SmsService::getConfig(),
            'mail'    => MailService::getConfig(),
            'bot'     => BotManager::getConfig(),
            default   => [],
        };
    }

    /**
     * 读单个区域的通道选项
     *
     * @return array<string,string>
     */
    private static function driverOptions(string $area): array
    {
        return match ($area) {
            'storage' => StorageManager::options(),
            'sms'     => SmsService::options(),
            'mail'    => MailService::options(),
            'bot'     => BotManager::options(),
            default   => [],
        };
    }

    /**
     * 区域名校验
     *
     * @return array<int,string>
     */
    private static function assertArea(?string $area): array
    {
        if (null === $area || '' === $area) {
            return array_keys(self::AREAS);
        }
        if (!isset(self::AREAS[$area])) {
            throw new BusinessException('未知的集成区域：' . $area);
        }

        return [$area];
    }
}
