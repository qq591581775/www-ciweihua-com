<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\enum\sys\SmsSceneEnum;
use app\common\enum\sys\SysSmsDriverEnum;
use app\common\exception\BusinessException;
use app\common\model\sys\SysSmsLog;
use app\common\service\sms\SmsService;

/**
 * 短信逻辑（后台配置 / 日志，前台发码）
 */
class SysSmsLogic extends BaseLogic
{
    /** 密钥回显占位，提交时原样带回表示「不修改」 */
    private const SECRET_MASK = '******';

    /**
     * 读取短信配置（密钥打码）
     */
    public static function getConfig(): array
    {
        $config = SmsService::config();

        return [
            'default'   => $config['default'],
            'sign'      => $config['sign'],
            'templates' => (object) $config['templates'],
            'aliyun'    => [
                'access_key_id'     => (string) ($config['aliyun']['access_key_id'] ?? ''),
                'access_key_secret' => self::mask((string) ($config['aliyun']['access_key_secret'] ?? '')),
                'region_id'         => (string) ($config['aliyun']['region_id'] ?? 'cn-hangzhou'),
            ],
            'tencent'   => [
                'secret_id'  => (string) ($config['tencent']['secret_id'] ?? ''),
                'secret_key' => self::mask((string) ($config['tencent']['secret_key'] ?? '')),
                'sdk_app_id' => (string) ($config['tencent']['sdk_app_id'] ?? ''),
                'region'     => (string) ($config['tencent']['region'] ?? 'ap-guangzhou'),
            ],
            // 前端下拉用：场景码 → 场景名、通道 → 通道名
            'scenes'    => SmsSceneEnum::options(),
            'drivers'   => SysSmsDriverEnum::options(),
        ];
    }

    /**
     * 保存短信配置
     *
     * @param array $params
     */
    public static function setConfig(array $params): bool
    {
        $default = (string) ($params['default'] ?? 'log');
        if (!SysSmsDriverEnum::known($default)) {
            throw new BusinessException('未知的短信通道');
        }

        $sign = trim((string) ($params['sign'] ?? ''));
        if ('' === $sign) {
            throw new BusinessException('请填写短信签名（需与服务商后台审核通过的签名一致）');
        }

        // 模板只收已知场景，空值直接丢掉，避免脏数据让「缺模板」的判断失效
        $templates = [];
        foreach ((array) ($params['templates'] ?? []) as $scene => $templateId) {
            $scene      = (string) $scene;
            $templateId = trim((string) $templateId);
            if ('' === $templateId || null === SmsSceneEnum::tryFrom($scene)) {
                continue;
            }
            $templates[$scene] = $templateId;
        }

        $oldAliyun = (array) (config('sms.aliyun', []) ?: []);
        $aliyun    = [
            'access_key_id'     => trim((string) ($params['aliyun']['access_key_id'] ?? '')),
            'access_key_secret' => self::unmask((string) ($params['aliyun']['access_key_secret'] ?? ''), (string) ($oldAliyun['access_key_secret'] ?? '')),
            'region_id'         => trim((string) ($params['aliyun']['region_id'] ?? 'cn-hangzhou')),
        ];

        $oldTencent = (array) (config('sms.tencent', []) ?: []);
        $tencent    = [
            'secret_id'  => trim((string) ($params['tencent']['secret_id'] ?? '')),
            'secret_key' => self::unmask((string) ($params['tencent']['secret_key'] ?? ''), (string) ($oldTencent['secret_key'] ?? '')),
            'sdk_app_id' => trim((string) ($params['tencent']['sdk_app_id'] ?? '')),
            'region'     => trim((string) ($params['tencent']['region'] ?? 'ap-guangzhou')),
        ];

        SysConfigLogic::set('sms', 'default', $default);
        SysConfigLogic::set('sms', 'sign', $sign);
        SysConfigLogic::set('sms', 'templates', $templates);
        SysConfigLogic::set('sms', 'aliyun', $aliyun);
        SysConfigLogic::set('sms', 'tencent', $tencent);

        return true;
    }

    /**
     * 发送测试短信
     *
     * @param array $params
     */
    public static function test(array $params): array
    {
        $mobile = trim((string) ($params['mobile'] ?? ''));

        SmsService::send($mobile, SmsSceneEnum::TEST->value, ['code' => '123456'], '测试短信：123456');

        return [
            'driver' => SmsService::config()['default'],
        ];
    }

    /**
     * 前台发送验证码
     *
     * @param array $params
     */
    public static function sendCode(array $params): array
    {
        $mobile = trim((string) ($params['mobile'] ?? ''));
        $scene  = (string) ($params['scene'] ?? '');

        if (null === SmsSceneEnum::tryFrom($scene)) {
            throw new BusinessException('未知的短信场景');
        }

        return SmsService::sendCode($mobile, $scene);
    }

    /**
     * 发送日志列表
     *
     * @param array $params
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'mobile'      => 'like',
            'scene'       => 'str',
            'driver'      => 'str',
            'status'      => 'int',
            'create_time' => 'time',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = SysSmsLog::where($where)->count();
        $lists = SysSmsLog::where($where)
            ->append(['scene_desc', 'driver_desc', 'status_desc', 'status_color'])
            ->order($sortField, $sortOrder)
            ->page($pageNo, $pageSize)
            ->select()
            ->toArray();

        return [
            'lists' => $lists,
            'count' => $count,
        ];
    }

    /**
     * 删除日志（支持单条与批量）
     *
     * @param array $params
     */
    public static function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];
        // 空参会落成 ['']，过滤掉才不会「一条没删中却报删除成功」
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            throw new BusinessException('参数错误');
        }
        SysSmsLog::destroy($ids);

        return true;
    }

    /**
     * 清空日志
     */
    public static function clear(): bool
    {
        SysSmsLog::where('id', '>', 0)->delete();

        return true;
    }

    /**
     * 密钥打码
     */
    private static function mask(string $value): string
    {
        return '' === $value ? '' : self::SECRET_MASK;
    }

    /**
     * 提交时收到的还是打码串，说明没改，沿用旧值
     */
    private static function unmask(string $value, string $old): string
    {
        return self::SECRET_MASK === $value ? $old : trim($value);
    }
}
