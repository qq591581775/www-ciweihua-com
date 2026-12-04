<?php

declare(strict_types=1);

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\enum\StatusEnum;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysFileLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminRoleMap;
use think\facade\Config;

/**
 * B 端统一登录
 *
 * 全系统只有 admin 一张 B 端账号表（多租户业务已全部下线），
 * 因此这里只做两件事：
 *   1. 校验 admin 账号（账号 / 手机号 / 邮箱 + 密码 + 状态）
 *   2. 校验该账号是否已分配角色（终端白名单后续再实现，当前不做终端限制）
 */
class AdminLoginLogic extends BaseLogic
{
    /**
     * 终端登录
     *
     * @param TerminalEnum $terminal 终端
     * @param array        $params   account / password
     * @return array
     * @throws BusinessException
     */
    public static function login(TerminalEnum $terminal, array $params): array
    {
        $identity = trim((string) ($params['account'] ?? ''));
        $admin    = null;

        try {
            $admin = Admin::where((new Admin())->loginField($identity), $identity)->find();
            if (empty($admin)) {
                throw new BusinessException('账号不存在');
            }
            if (!verify_password((string) ($params['password'] ?? ''), (string) $admin->password)) {
                throw new BusinessException('账号或密码错误');
            }
            if (StatusEnum::DISABLED->value === (int) $admin->status) {
                throw new BusinessException('账号已停用');
            }

            self::assertRoleAssigned((int) $admin->id);

            $info    = AdminTokenLogic::setToken((int) $admin->id, $terminal->value);
            $avatar  = $admin->avatar ? $admin->avatar : Config::get('site.default_image_admin_avatar');
            $avatar  = SysFileLogic::getFileUrl($avatar);

            AdminLogLogic::recordLogin($admin, true);

            return [
                'username'  => (string) ($info['username'] ?? ''),
                'avatar'    => $avatar,
                'role_name' => (string) ($info['role_name'] ?? ''),
                'token'     => (string) ($info['token'] ?? ''),
                'terminal'  => $terminal->value,
                'root'      => is_super_admin((int) $admin->id) ? 1 : 0,
            ];
        } catch (\Throwable $e) {
            AdminLogLogic::recordLogin($admin, false, $e->getMessage());

            throw $e;
        }
    }

    /**
     * 校验账号已分配角色
     *
     * 超管直通；其余账号至少要有一个角色。终端白名单（原 admin_role.terminals）
     * 已从表结构移除，后续单独实现，这里不按终端拦截。
     *
     * @param int $adminId 管理员 ID
     * @return void
     * @throws BusinessException
     */
    private static function assertRoleAssigned(int $adminId): void
    {
        if (is_super_admin($adminId)) {
            return;
        }

        $roleIds = AdminRoleMap::where('admin_id', $adminId)->column('role_id');
        if (empty($roleIds)) {
            throw new BusinessException('账号未分配角色，无法登录');
        }
    }

}
