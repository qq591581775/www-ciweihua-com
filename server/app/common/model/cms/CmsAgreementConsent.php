<?php

declare(strict_types=1);

namespace app\common\model\cms;

/**
 * 协议同意记录模型
 *
 * 只追加不修改：用户、协议、版本、场景四个维度定一条记录，
 * 同一用户在同一版本同一场景重复提交不再新增，保留首次同意的 IP 与时间。
 *
 * @property int    $id          主键
 * @property int    $user_id     用户ID
 * @property int    $category_id 协议栏目ID
 * @property int    $version_id  协议版本ID
 * @property string $version     版本号
 * @property string $scene       场景: [register=注册 view=协议页]
 * @property string $terminal    终端: [web wap]
 * @property string $ip          客户端IP
 * @property string $user_agent  客户端UA
 * @property string $create_time 创建时间
 */
class CmsAgreementConsent extends \app\BaseModel
{
}
