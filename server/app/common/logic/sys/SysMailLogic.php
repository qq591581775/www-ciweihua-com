<?php

declare(strict_types=1);

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\enum\sys\MailSceneEnum;
use app\common\enum\sys\SysMailDriverEnum;
use app\common\exception\BusinessException;
use app\common\model\sys\SysMailLog;
use app\common\service\mail\MailService;

/**
 * 邮件逻辑（后台配置 / 日志，前台发码）
 */
class SysMailLogic extends BaseLogic
{
    /** 密码回显占位 */
    private const SECRET_MASK = '******';

    /** 加密方式 */
    // 注意：不能拿空串表示「不加密」——SysConfigService::get() 把空值当未设置，
    // 会回落成默认值 ssl，于是明文服务器被当成 SSL 连。用 none 这个显式取值。
    private const SECURES = [
        'none' => '不加密（25 端口）',
        'ssl'  => 'SSL（465 端口）',
        'tls'  => 'STARTTLS（587 端口）',
    ];

    /**
     * 读取邮件配置（密码打码）
     */
    public static function getConfig(): array
    {
        $config = MailService::config();

        return [
            'driver'    => $config['driver'],
            'host'      => $config['host'],
            'port'      => $config['port'],
            'user'      => $config['user'],
            'pass'      => '' === $config['pass'] ? '' : self::SECRET_MASK,
            'secure'    => $config['secure'],
            'from'      => $config['from'],
            'from_name' => $config['from_name'],
            'timeout'   => $config['timeout'],
            // 前端下拉
            'drivers'   => SysMailDriverEnum::options(),
            'secures'   => self::SECURES,
            'scenes'    => MailSceneEnum::options(),
        ];
    }

    /**
     * 保存邮件配置
     *
     * @param array $params
     */
    public static function setConfig(array $params): bool
    {
        $driver = (string) ($params['driver'] ?? 'log');
        if (!SysMailDriverEnum::known($driver)) {
            throw new BusinessException('未知的邮件通道');
        }

        $secure = (string) ($params['secure'] ?? 'none');
        if (!array_key_exists($secure, self::SECURES)) {
            throw new BusinessException('不支持的加密方式');
        }

        $host = trim((string) ($params['host'] ?? ''));
        $from = trim((string) ($params['from'] ?? ''));
        if ('smtp' === $driver) {
            if ('' === $host) {
                throw new BusinessException('请填写 SMTP 服务器地址');
            }
            if ('' === $from) {
                throw new BusinessException('请填写发件人邮箱');
            }
        }

        $oldPass = (string) config('mail.pass', '');
        $pass    = (string) ($params['pass'] ?? '');
        $pass    = self::SECRET_MASK === $pass ? $oldPass : trim($pass);

        SysConfigLogic::set('mail', 'driver', $driver);
        SysConfigLogic::set('mail', 'host', $host);
        SysConfigLogic::set('mail', 'port', (int) ($params['port'] ?? 465));
        SysConfigLogic::set('mail', 'user', trim((string) ($params['user'] ?? '')));
        SysConfigLogic::set('mail', 'pass', $pass);
        SysConfigLogic::set('mail', 'secure', $secure);
        SysConfigLogic::set('mail', 'from', $from);
        SysConfigLogic::set('mail', 'from_name', trim((string) ($params['from_name'] ?? '')));
        SysConfigLogic::set('mail', 'timeout', max(3, (int) ($params['timeout'] ?? 10)));

        return true;
    }

    /**
     * 发送测试邮件
     *
     * @param array $params
     */
    public static function test(array $params): void
    {
        $email = trim((string) ($params['email'] ?? ''));
        $site  = (string) config('site.name', '');

        MailService::send(
            $email,
            '【' . $site . '】测试邮件',
            '<p>这是一封来自 ' . $site . ' 的测试邮件。</p><p>收到它说明邮件通道配置可用。</p>',
            MailSceneEnum::TEST->value,
            '测试邮件'
        );
    }

    /**
     * 前台发送验证码
     *
     * @param array $params
     */
    public static function sendCode(array $params): array
    {
        $email = trim((string) ($params['email'] ?? ''));
        $scene = (string) ($params['scene'] ?? '');

        if (null === MailSceneEnum::tryFrom($scene)) {
            throw new BusinessException('未知的邮件场景');
        }

        return MailService::sendCode($email, $scene);
    }

    /**
     * 邮件日志列表
     *
     * @param array $params
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'email'       => 'like',
            'scene'       => 'str',
            'driver'      => 'str',
            'status'      => 'int',
            'create_time' => 'time',
        ]);
        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = SysMailLog::where($where)->count();
        $lists = SysMailLog::where($where)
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
        SysMailLog::destroy($ids);

        return true;
    }

    /**
     * 清空日志
     */
    public static function clear(): bool
    {
        SysMailLog::where('id', '>', 0)->delete();

        return true;
    }
}
