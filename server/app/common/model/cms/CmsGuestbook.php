<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 内容留言板模型
 *
 * @property int         $id          主键
 * @property string      $name        留言人
 * @property string      $contact     联系方式
 * @property string      $content     留言内容
 * @property string      $reply       回复内容
 * @property string|null $reply_time  回复时间
 * @property int         $status      状态: [0=待回复 1=已回复]
 * @property string      $create_time 创建时间
 * @property string      $update_time 更新时间
 */
class CmsGuestbook extends \app\BaseModel
{
}
