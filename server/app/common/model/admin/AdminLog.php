<?php

declare(strict_types=1);

namespace app\common\model\admin;

use app\BaseModel;

/**
 * 管理员操作日志（表名 admin_log）
 *
 * @property int    $id          主键
 * @property int    $admin_id    管理员ID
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
}
