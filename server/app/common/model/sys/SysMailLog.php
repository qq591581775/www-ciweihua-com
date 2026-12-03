<?php

declare(strict_types=1);

namespace app\common\model\sys;

use app\common\enum\sys\MailSceneEnum;
use app\common\enum\sys\SendStatusEnum;
use app\common\enum\sys\SysMailDriverEnum;

/**
 * 邮件发送日志
 *
 * @property int    $id          主键
 * @property string $email       收件邮箱
 * @property string $scene       业务场景
 * @property string $subject     主题
 * @property string $content     正文摘要
 * @property string $driver      通道标识（log/smtp）
 * @property int    $status      发送状态（SendStatusEnum：1=成功 0=失败）
 * @property string $result      通道返回
 * @property string $ip          请求 IP
 * @property string $create_time 创建时间
 */
class SysMailLog extends \app\BaseModel
{
    /**
     * 表里只有 create_time
     *
     * @var bool
     */
    protected $updateTime = false;

    /**
     * 场景名
     */
    public function getSceneDescAttr(mixed $value = null, array $data = []): string
    {
        $scene = MailSceneEnum::tryFrom((string) ($data['scene'] ?? ''));

        return $scene?->desc() ?? (string) ($data['scene'] ?? '');
    }

    /**
     * 通道名
     */
    public function getDriverDescAttr(mixed $value = null, array $data = []): string
    {
        $driver = SysMailDriverEnum::tryFrom((string) ($data['driver'] ?? ''));

        return $driver?->desc() ?? (string) ($data['driver'] ?? '');
    }

    /**
     * 状态名
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return SendStatusEnum::tryFrom((int) ($data['status'] ?? 0))?->desc() ?? '';
    }

    /**
     * 状态配色档位
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return SendStatusEnum::tryFrom((int) ($data['status'] ?? 0))?->color() ?? 'info';
    }
}
