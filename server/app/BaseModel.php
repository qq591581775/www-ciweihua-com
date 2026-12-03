<?php

declare(strict_types=1);

namespace app;

use app\common\enum\StatusEnum;

/**
 * 基础模型（表名由子类类名自动映射，禁止配置 $name / $table；不做软删除，destroy 即物理删除）
 */
abstract class BaseModel extends \think\Model
{
    /**
     * 获取图片完整地址
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getImageDescAttr(mixed $value = null, array $data = []): string
    {
        if (empty($data['image'])) {
            return '';
        }

        return \app\common\logic\sys\SysFileLogic::getFileUrl((string) $data['image']);
    }

    /**
     * 获取显示状态属性
     *
     * @param mixed $value
     * @param array $data
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? StatusEnum::from($data['status'])->desc() : '';
    }
}
