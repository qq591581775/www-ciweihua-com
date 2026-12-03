<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\model\user\User;

/**
 * 内容评论模型
 *
 * 必须登录才能评，所以不建历史的 nickname / email / mobile 三列游客身份：
 * 展示用的用户名由 user 关联现查，账号删了显示「—」，与后台其余「用户」列同一口径。
 *
 * @property int         $id           主键
 * @property int         $article_id   文章ID
 * @property int         $pid          上级评论ID:0=直接评文章
 * @property int         $user_id      评论用户ID
 * @property string      $content      评论内容
 * @property string      $ip           评论IP
 * @property int         $audit_status 审核状态: [0=待审核 1=已通过 2=已驳回]
 * @property string      $audit_remark 审核意见
 * @property string      $create_time  创建时间
 * @property string      $update_time  更新时间
 */
class CmsComment extends \app\BaseModel
{

    /**
     * 评论人
     *
     * @return \think\model\relation\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * 被评论的文章
     *
     * @return \think\model\relation\BelongsTo
     */
    public function article()
    {
        return $this->belongsTo(CmsArticle::class, 'article_id', 'id');
    }

    /**
     * 获取审核状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getAuditStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['audit_status']) ? CmsAuditStatusEnum::from((int) $data['audit_status'])->desc() : '';
    }

    /**
     * 获取审核状态配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getAuditStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsAuditStatusEnum::from((int) ($data['audit_status'] ?? CmsAuditStatusEnum::PENDING->value))->color();
    }
}
