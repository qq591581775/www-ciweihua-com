<?php

declare(strict_types=1);

namespace app\common\validate\cms;

/**
 * 协议同意记录验证器（对应 cms_agreement_consent 表）
 */
class CmsAgreementConsentValidate extends \app\BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'category_id' => 'integer|egt:0',
        'user_id'     => 'integer|egt:0',
        'scene'       => 'in:register,view',
        'slug'        => 'require|alphaDash|length:1,64',
        'terminal'    => 'in:web,wap',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'category_id.integer' => '协议参数不正确',
        'category_id.egt'     => '协议参数不正确',
        'user_id.integer'     => '用户参数不正确',
        'user_id.egt'         => '用户参数不正确',
        'scene.in'            => '同意场景不正确',
        'slug.require'        => '请选择协议',
        'slug.alphaDash'      => '协议别名不正确',
        'slug.length'         => '协议别名不正确',
        'terminal.in'         => '终端参数不正确',
    ];

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['category_id', 'user_id', 'scene', 'page_no', 'page_size']);
    }

    /**
     * 汇总场景
     *
     * @return self
     */
    public function sceneStat(): self
    {
        return $this->only(['category_id']);
    }

    /**
     * 前台同意场景
     *
     * @return self
     */
    public function sceneConsent(): self
    {
        return $this->only(['slug', 'terminal']);
    }

    /**
     * 前台同意状态场景
     *
     * @return self
     */
    public function sceneStatus(): self
    {
        return $this->only(['slug']);
    }
}
