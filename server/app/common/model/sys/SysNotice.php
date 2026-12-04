<?php

declare(strict_types=1);

namespace app\common\model\sys;

/**
 * 系统通知场景配置
 *
 * @property int    $id        主键
 * @property string $scene     场景标识
 * @property string $name      场景名称
 * @property string $channels  发送方式（site,mail,sms,dingtalk）
 * @property string $receivers 接收人
 * @property string $template  内容模板
 * @property int    $status    状态
 * @property string $remark    备注
 */
class SysNotice extends \app\BaseModel
{
}
