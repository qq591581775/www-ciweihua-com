<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsAgreementVersion;

/**
 * 协议版本验证器（对应 cms_agreement_version 表）
 */
class CmsAgreementVersionValidate extends \app\BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'          => 'require|checkVersion',
        'category_id' => 'require|integer|gt:0',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'          => '请选择协议版本',
        'id.checkVersion'     => '协议版本不存在',
        'category_id.require' => '请选择协议',
        'category_id.integer' => '协议参数不正确',
        'category_id.gt'      => '协议参数不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['category_id', 'page_no', 'page_size']);
    }

    /**
     * 详情场景
     *
     * @return self
     */
    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }

    /**
     * 校验版本存在
     *
     * @param mixed $value
     * @return bool
     */
    protected function checkVersion(mixed $value): bool
    {
        return !CmsAgreementVersion::findOrEmpty((int) $value)->isEmpty();
    }
}
