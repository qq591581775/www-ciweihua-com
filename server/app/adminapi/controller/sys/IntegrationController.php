<?php

declare(strict_types=1);

namespace app\adminapi\controller\sys;

use app\BaseController;
use app\common\service\integration\IntegrationService;

/**
 * 集成中心（云存储 / 短信 / 邮箱 / 支付 / 机器人统一配置）
 */
class IntegrationController extends BaseController
{
    /**
     * 通道选项
     */
    public function options()
    {
        $area = trim((string) $this->request->get('area', ''));

        return $this->success(IntegrationService::options('' !== $area ? $area : null));
    }

    /**
     * 读取配置（密钥打码）
     */
    public function config()
    {
        $area = trim((string) $this->request->get('area', ''));

        return $this->success(IntegrationService::config('' !== $area ? $area : null));
    }

    /**
     * 保存配置
     */
    public function save()
    {
        $area  = trim((string) $this->request->post('area', ''));
        $input = $this->request->post('config', []);
        if (!is_array($input)) {
            $input = json_decode((string) $input, true) ?: [];
        }
        IntegrationService::save($area, $input);

        return $this->success([], '保存成功', 1);
    }

    /**
     * 连通性测试
     */
    public function test()
    {
        $area   = trim((string) $this->request->post('area', ''));
        $params = $this->request->post('params', []);
        $result = IntegrationService::test($area, is_array($params) ? $params : []);

        return $this->success($result, '测试成功', 1);
    }
}
