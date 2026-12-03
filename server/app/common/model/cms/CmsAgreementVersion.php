<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 协议版本模型
 *
 * 协议正文以版本快照留存：栏目表只放当前正文，历史版本落在这里，
 * 前台按生效时间取最新已发布版本，用户同意记录再绑定到具体 version_id。
 *
 * @property int    $id             主键
 * @property int    $category_id    协议栏目ID
 * @property string $version        版本号
 * @property string $title          版本标题
 * @property string $summary        版本说明
 * @property string $content        版本正文
 * @property string $effective_time 生效时间
 * @property int    $status         状态: [1=已发布 0=草稿 2=已归档]
 * @property string $create_time    创建时间
 * @property string $update_time    更新时间
 */
class CmsAgreementVersion extends \app\BaseModel
{
}
