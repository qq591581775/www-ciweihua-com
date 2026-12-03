<?php

declare(strict_types=1);

namespace app\adminapi\controller;

use app\BaseController;
use app\common\enum\TerminalEnum;
use app\common\exception\BusinessException;
use app\common\logic\admin\AdminLoginLogic;
use app\common\logic\admin\AdminLogic;
use app\common\logic\sys\SysConfigLogic;
use app\common\validate\admin\AdminValidate;
use think\Response;

/**
 * adminapi 统一入口控制器
 *
 * 承载全部 B 端终端的登录 / 登出 / 工作台 / 清缓存。
 * 登录通过 terminal 参数区分终端（admin / pc / web / weapp / official / h5 / ios / android），token 写入对应缓存。
 */
class IndexController extends BaseController
{
    protected array $noNeedLogin = ['account', 'config'];

    /**
     * 工作台是登录后的公共落地页，不做菜单权限校验
     *
     * 非超管账号即使还没被分配菜单，也要能看到工作台，否则登录成功即被挡住。
     */
    protected array $noNeedAuth = ['index'];

    /**
     * 工作台
     */
    public function index(): Response
    {
        $result = SysConfigLogic::workbench();

        return $this->success($result);
    }

    /**
     * 基础配置（免登录，供登录页下发站点标题 / logo / favicon 等）
     */
    public function config(): Response
    {
        return $this->success(SysConfigLogic::getConfig('admin'));
    }

    /**
     * 清除系统缓存
     */
    public function clear(): Response
    {
        SysConfigLogic::clearCache();

        return $this->success([], '清除成功', 1);
    }

    /**
     * 统一登录入口
     *
     * 请求参数：account / password / terminal（TerminalEnum 的 value）
     * B 端终端共用 admin 一张账号表，登录后不再挂任何商户 / 供应商 / 代理关联。
     */
    public function account(): Response
    {
        $params   = (new AdminValidate())->post()->goCheck('login');
        $terminal = (string) ($params['terminal'] ?? TerminalEnum::ADMIN->value);

        try {
            $enum = TerminalEnum::from($terminal);
        } catch (\ValueError) {
            throw new BusinessException('未知的终端类型');
        }

        if ('api' === $enum->apiPrefix()) {
            throw new BusinessException('该终端请使用用户端登录');
        }

        return $this->success(AdminLoginLogic::login($enum, $params), '登录成功');
    }

    /**
     * 统一登出入口
     *
     * 根据 loginType 调用对应实体的登出逻辑。
     */
    public function logout(): Response
    {
        $info = (array) $this->request->adminInfo;

        $result = (new AdminLogic())->logout($info);

        if ($result) {
            return $this->success([], '退出成功');
        }

        return $this->error('退出失败');
    }
}
