<?php

namespace app\common\logic\admin;

use app\BaseLogic;
use app\common\cache\admin\AdminAuthCache;
use app\common\cache\admin\AdminTokenCache;
use app\common\enum\StatusEnum;
use app\common\exception\BusinessException;
use app\common\logic\sys\SysFileLogic;
use app\common\model\admin\Admin;
use app\common\model\admin\AdminRole;
use app\common\model\admin\AdminRoleMap;
use app\common\model\admin\AdminToken;
use think\facade\Config;
use think\facade\Db;

/**
 * 管理员逻辑
 */
class AdminLogic extends BaseLogic
{
    /**
     * 管理员列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        $where = $this->buildWhere($params, [
            'id'          => 'int',
            'username'    => 'like',
            'nickname'    => 'like',
            'mobile'      => 'like',
            'email'       => 'like',
            'status'      => 'int',
            'create_time' => 'time',
            'update_time' => 'time',
        ]);
        // 快捷搜索：一个词同时匹配用户名 / 手机号 / 邮箱
        if (!empty($params['keyword'])) {
            $where[] = ['username|mobile|email', 'like', '%' . $params['keyword'] . '%'];
        }
        // 角色筛选：该角色下一个管理员都没有时也要返回空集，不能用 empty() 跳过条件
        if (isset($params['role_id']) && '' !== $params['role_id']) {
            $adminIds = AdminRoleMap::where('role_id', $params['role_id'])->column('admin_id');
            $where[] = ['id', 'in', $adminIds ?: [0]];
        }

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $count = Admin::where($where)->count();

        $field = [
            'id', 'nickname', 'username', 'mobile', 'email', 'create_time', 'update_time', 'status',
            'avatar',
        ];

        $adminLists = Admin::field($field)
            ->where($where)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->append(['role_id', 'root', 'status_desc', 'status_color', 'avatar_desc'])
            ->select()
            ->toArray()
        ;

        // 角色数组（'角色id'=>'角色名称')
        $roleLists = AdminRole::column('name', 'id');

        // 管理员列表增加角色名称：role_list 为角色名数组（标签模式），role_name 为斜杠拼接（兼容导出/排序）
        foreach ($adminLists as $k => $v) {
            $roleNameList = [];
            if (is_super_admin((int) $v['id'])) {
                $roleNameList[] = '系统管理员';
            } else {
                foreach ($v['role_id'] as $roleId) {
                    if (isset($roleLists[$roleId])) {
                        $roleNameList[] = $roleLists[$roleId];
                    }
                }
            }

            $adminLists[$k]['role_list'] = $roleNameList;
            $adminLists[$k]['role_name'] = implode('/', $roleNameList);
        }

        return [
            'lists'     => $adminLists,
            'count'     => $count,
        ];
    }

    /**
     * 添加管理员
     *
     * @param array $params
     */
    public static function add(array $params)
    {
        Db::startTrans();

        try {
            $password = create_password($params['password']);
            $defaultAvatar = config('admin.default_image_admin_avatar');
            $avatar        = !empty($params['avatar']) ? SysFileLogic::setFileUrl($params['avatar']) : $defaultAvatar;

            $admin = Admin::create([
                'nickname' => $params['nickname'],
                'username' => $params['username'],
                'mobile'   => $params['mobile'] ?? '',
                'email'    => $params['email'] ?? '',
                'avatar'   => $avatar,
                'password' => $password,
                'status'   => $params['status'] ?? 1,
            ]);

            // 角色
            self::insertRole($admin['id'], $params['role_id'] ?? []);

            Db::commit();

            return true;
        } catch (\Exception $e) {
            Db::rollback();

            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 编辑管理员
     *
     * @param array $params
     * @return bool
     */
    public static function edit(array $params): bool
    {
        Db::startTrans();

        try {
            // 基础信息
            $data = [
                'id'       => $params['id'],
                'nickname' => $params['nickname'],
                'username' => $params['username'],
                'mobile'   => $params['mobile'] ?? '',
                'email'    => $params['email'] ?? '',
                'status'   => $params['status'],
            ];

            // 头像
            $data['avatar'] = !empty($params['avatar']) ? SysFileLogic::setFileUrl($params['avatar']) : '';

            // 密码
            if (!empty($params['password'])) {
                $data['password'] = create_password($params['password']);
            }

            // 禁用或更换角色后.设置token过期
            $roleId   = AdminRoleMap::where('admin_id', $params['id'])->column('role_id');
            $editRole = false;
            if (!empty(array_diff_assoc($roleId, $params['role_id']))) {
                $editRole = true;
            }

            if (0 == $params['status'] || $editRole) {
                self::expireTokensByAdminId($params['id']);
            }

            Admin::update($data);
            (new AdminAuthCache($params['id']))->clearAuthCache();

            // 删除旧的关联信息
            (new AdminRoleMap())->delByUserId($params['id']);
            // 角色
            self::insertRole($params['id'], $params['role_id']);

            Db::commit();

            return true;
        } catch (\Exception $e) {
            Db::rollback();

            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 删除管理员（支持批量，跳过超管）
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = is_array($params['id']) ? $params['id'] : [$params['id']];

        Db::startTrans();

        try {
            foreach ($ids as $id) {
                $admin = Admin::findOrEmpty($id);
                if ($admin->isEmpty() || is_super_admin((int) $admin->id)) {
                    continue;
                }
                Admin::destroy($admin->id);

                // 设置token过期
                self::expireTokensByAdminId((int) $admin->id);
                (new AdminAuthCache((int) $admin->id))->clearAuthCache();

                // 删除旧的关联信息
                (new AdminRoleMap())->delByUserId($admin->id);
            }

            Db::commit();

            return true;
        } catch (\Exception $e) {
            Db::rollback();

            throw new BusinessException($e->getMessage());
        }
    }

    /**
     * 过期token
     *
     * @param mixed $token
     * @return bool
     */
    public static function expireToken($token): bool
    {
        $adminSession = AdminToken::where('token', '=', $token)
            ->with('admin')
            ->find()
        ;

        if (empty($adminSession)) {
            return false;
        }

        $adminSession->expire_time = datetime();
        $adminSession->save();

        return (new AdminTokenCache())->deleteAdminInfo($token);
    }

    /**
     * 批量过期指定管理员的所有 token
     */
    public static function expireTokensByAdminId(int $adminId): void
    {
        $tokens = AdminToken::where('admin_id', $adminId)->column('token');
        if (empty($tokens)) {
            return;
        }
        AdminToken::whereIn('token', $tokens)->update(['expire_time' => datetime()]);
        foreach ($tokens as $token) {
            (new AdminTokenCache())->deleteAdminInfo($token);
        }
    }

    /**
     * 查看管理员详情
     *
     * @param mixed $params
     * @param mixed $action
     * @return array
     */
    public static function detail($params, $action = 'detail'): array
    {
        $admin = Admin::field([
            'id', 'username', 'mobile', 'email', 'nickname', 'status', 'avatar',
            'create_time', 'update_time',
        ])->findOrEmpty($params['id'])
            ->append(['role_id', 'root', 'avatar_desc', 'status_desc', 'status_color'])
            ->toArray()
        ;

        if ('detail' == $action) {
            return $admin;
        }

        $result['user'] = $admin;
        $result['menu'] = AdminMenuLogic::getMenuByAdminId($params['id']);
        $result['permissions'] = AdminMenuLogic::getBtnAuthByRoleId($admin);

        return $result;
    }

    /**
     * 编辑超级管理员
     *
     * @param mixed $params
     */
    public static function editSelf($params)
    {
        $data = [
            'id'     => $params['admin_id'],
            'nickname' => $params['nickname'],
            'avatar' => SysFileLogic::setFileUrl($params['avatar']),
            'mobile' => $params['mobile'] ?? '',
            'email'  => $params['email'] ?? '',
        ];

        if (!empty($params['password'])) {
            $data['password'] = create_password($params['password']);
        }

        return Admin::update($data);
    }

    /**
     * 新增角色
     *
     * @param mixed $adminId
     * @param mixed $roleIds
     */
    public static function insertRole($adminId, $roleIds)
    {
        if (!empty($roleIds)) {
            // 角色
            $roleData = [];
            foreach ($roleIds as $roleId) {
                $roleData[] = [
                    'admin_id' => $adminId,
                    'role_id'  => $roleId,
                ];
            }
            (new AdminRoleMap())->insertAll($roleData);
        }
    }

    /**
     * 管理员账号登录
     *
     * 登录 / 登出日志在此内联记录（调 AdminLogLogic，不走事件机制）：
     * 它们在认证链的特殊位置——登录动作免登录、无 adminInfo，且 TP8 Pipeline
     * 每个中间件层都捕获下一层异常并转 Response（不向上传播），AdminLogMiddleware
     * 在 Auth 之后，其 catch 永远接不到控制器抛出的业务异常，故登录 / 登出日志
     * 由本逻辑直接落库，中间件只承担常规写操作日志。
     *
     * @param mixed $params
     */
    public function login($params)
    {
        $terminal = (string) ($params['terminal'] ?? \app\common\enum\TerminalEnum::ADMIN->value);

        return AdminLoginLogic::login(\app\common\enum\TerminalEnum::from($terminal), $params);
    }

    /**
     * 退出登录
     *
     * @param mixed $adminInfo
     */
    public function logout($adminInfo)
    {
        if (!isset($adminInfo['token'])) {
            return false;
        }

        $result = AdminTokenLogic::expireToken($adminInfo['token']);

        // 登出留痕（token 不落库），失败也记一条便于审计
        AdminLogLogic::recordLogout($adminInfo, false !== $result);

        return false === $result ? true : $result;
    }
}
