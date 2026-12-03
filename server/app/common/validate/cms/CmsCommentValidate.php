<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\model\cms\CmsComment;

/**
 * 内容评论验证器（对应 cms_comment 表）
 *
 * 评论没有后台「新增 / 编辑」场景：写入口在用户端（api 应用，见 sceneFrontAdd），
 * 后台只做审核与删除，所以这里是 lists / frontAdd / detail / audit / delete 五个场景。
 */
class CmsCommentValidate extends \app\BaseValidate
{
    /**
     * 列表可排序列
     */
    private const SORT_COLUMNS = ['id', 'article_id', 'pid', 'user_id', 'content', 'audit_status', 'create_time', 'update_time'];

    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id'           => 'require|checkComment',
        'article_id'   => 'integer|egt:0',
        'content'      => 'max:1000',
        // audit_status 的取值要在运行时拼自枚举，见 __construct
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'id.require'        => '参数缺失',
        'article_id.integer' => '文章ID不正确',
        'article_id.egt'    => '文章ID不正确',
        'article_id.require' => '请指定评论的文章',
        'content.max'       => '评论内容长度不能超过1000',
        'content.require'   => '请填写评论内容',
        'audit_status.require' => '请选择审核结果',
        'audit_status.in'   => '审核状态值错误',
        'sort_field.in'     => '排序字段不正确',
    ];

    /**
     * 构造函数：拼出依赖枚举与列白名单的规则
     */
    public function __construct()
    {
        parent::__construct();

        $this->rule['audit_status'] = 'require|in:' . implode(',', CmsAuditStatusEnum::values());
        $this->rule['sort_field']   = 'in:' . implode(',', self::SORT_COLUMNS);
    }

    /**
     * 列表场景
     *
     * @return self
     */
    public function sceneLists(): self
    {
        return $this->only(['id', 'article_id', 'content', 'audit_status', 'user_name', 'create_time_start', 'create_time_end', 'update_time_start', 'update_time_end', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkComment')
            ->remove('audit_status', 'require')
            // content 在这里是搜索关键词，长度上限只约束「写入」，筛得再长也不该被拦下
            ->remove('content', 'max')
        ;
    }

    /**
     * 前台发表场景
     *
     * article_id 的写入侧要真文章：库里默认 0 表示「未挂文章」，前台传 0 不该收到评论成功。
     *
     * @return self
     */
    public function sceneFrontAdd(): self
    {
        return $this->only(['article_id', 'pid', 'content'])
            ->append('article_id', 'require|egt:1')
            ->append('content', 'require')
        ;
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
     * 审核场景
     *
     * @return self
     */
    public function sceneAudit(): self
    {
        return $this->only(['id', 'audit_status', 'audit_remark']);
    }

    /**
     * 删除场景
     *
     * @return self
     */
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    /**
     * 校验评论是否存在
     *
     * @param mixed $value
     * @return bool|string
     */
    public function checkComment(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }

        $count = CmsComment::whereIn('id', $ids)->count();
        if ($count !== count($ids)) {
            return '评论不存在';
        }

        return true;
    }
}
