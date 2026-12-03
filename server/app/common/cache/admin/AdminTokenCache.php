<?php

namespace app\common\cache\admin;

use app\common\cache\BaseCache;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminToken;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

/**
 * 平台管理员token缓存
 *
 * 只认 admin / admin_token 两张表；商户端登录体系已移除，这是唯一的管理端令牌缓存。
 */
class AdminTokenCache extends BaseCache
{
    private $prefix = 'token_admin_';

    /**
     * 通过token获取缓存管理员信息.
     *
     * @param mixed $token
     *
     * @return false|mixed
     */
    public function getAdminInfo($token)
    {
        // 直接从缓存获取
        $adminInfo = $this->get($this->prefix . $token);
        if ($adminInfo) {
            return $adminInfo;
        }

        // 从数据获取信息被设置缓存(可能后台清除缓存）
        $adminInfo = $this->setAdminInfo($token);
        if ($adminInfo) {
            return $adminInfo;
        }

        return false;
    }

    /**
     * 通过有效token设置管理信息缓存.
     *
     * @param mixed $token
     *
     * @return array|false|mixed
     *
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function setAdminInfo($token)
    {
        $adminSession = AdminToken::where([['token', '=', $token], ['expire_time', '>', datetime()]])
            ->find()
        ;
        if (empty($adminSession)) {
            return [];
        }
        $admin = Admin::where('id', '=', $adminSession->admin_id)
            ->append(['role_id'])
            ->find()
        ;

        $roleName = '';
        if (is_super_admin((int) $admin->id)) {
            $roleName = '系统管理员';
        } else {
            $roleLists = AdminRole::column('name', 'id');
            foreach ($admin['role_id'] as $roleId) {
                $roleName .= ($roleLists[$roleId] ?? '') . '/';
            }
            $roleName = trim($roleName, '/');
        }

        $adminInfo = [
            'admin_id'   => $admin->id,
            'root'       => is_super_admin((int) $admin->id) ? 1 : 0,
            'nickname'   => $admin->nickname,
            'username'   => $admin->username,
            'role_name'  => $roleName,
            'role_id'    => $admin->role_id,
            'token'      => $token,
            'terminal'   => $adminSession->terminal,
            'expire_time' => $adminSession->expire_time,
        ];
        $this->set($this->prefix . $token, $adminInfo, new \DateTime((string) $adminSession->expire_time));

        return $this->getAdminInfo($token);
    }

    /**
     * 删除缓存.
     *
     * @param mixed $token
     *
     * @return bool
     */
    public function deleteAdminInfo($token)
    {
        return $this->delete($this->prefix . $token);
    }
}
