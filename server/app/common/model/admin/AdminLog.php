<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;
use app\common\enum\TerminalEnum;

/**
 * 管理员操作日志（表名 admin_log）
 *
 * @property int    $id          主键
 * @property int    $admin_id    管理员ID
 * @property string $username    管理员用户名快照（管理员被删除后仍保留）
 * @property string $terminal    客户端终端（TerminalEnum 的英文值）
 * @property string $action      操作名称
 * @property string $url         访问链接
 * @property string $params      请求参数 JSON
 * @property string $result      返回结果 JSON
 * @property string $ip          请求 IP
 * @property string $create_time 创建时间
 */
class AdminLog extends BaseModel
{
    /**
     * 表里只有 create_time，没有 update_time
     *
     * @var bool
     */
    protected $updateTime = false;

    /**
     * 日志归属的管理员
     *
     * @return \think\model\relation\BelongsTo
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id', 'id');
    }

    /**
     * 终端描述
     *
     * 与 admin_token 同源（TerminalEnum），两个列表的终端名称与配色因此完全一致。
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTerminalDescAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'] ?? null)?->label() ?? '';
    }

    /**
     * 终端配色档位
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getTerminalColorAttr(mixed $value = null, array $data = []): string
    {
        return TerminalEnum::fromValue($data['terminal'] ?? null)?->color() ?? 'info';
    }
}