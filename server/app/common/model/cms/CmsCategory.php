<?php

declare(strict_types=1);

namespace app\common\model\cms;

use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;

/**
 * 内容栏目模型
 *
 * 树形结构：pid=0 是顶级栏目。单页与链接栏目也落在这张表，靠 type 区分点开之后的行为，
 * 不再另建两张「单页表 / 友情链表」——它们缺的只是 content 与 link_url 两栏，
 * 拆成三张表反而让前台导航要合三次数据才能排一版菜单。
 *
 * @property int         $id            主键
 * @property int         $pid           上级栏目ID:0=顶级
 * @property string      $name          栏目名称
 * @property string      $icon          栏目图标(emoji 或图标名)
 * @property string      $type          栏目类型: normal/single/product/service/activity/case/agreement/site/page/video/link
 * @property string      $image         栏目图片
 * @property string      $description   栏目描述
 * @property string      $link_url      外部链接地址
 * @property string|null $content       单页正文
 * @property string      $seo_title     SEO标题
 * @property string      $seo_keywords  SEO关键词
 * @property string      $seo_description SEO描述
 * @property int         $sort          排序
 * @property int         $status        状态: [1=显示 0=隐藏]
 * @property string      $remark        备注
 * @property string      $create_time   创建时间
 * @property string      $update_time   更新时间
 */
class CmsCategory extends \app\BaseModel
{

    /**
     * 栏目下的文章
     *
     * @return \think\model\relation\HasMany
     */
    public function articles()
    {
        return $this->hasMany(CmsArticle::class, 'cid', 'id');
    }

    /**
     * 获取栏目类型描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTypeDescAttr(mixed $value = null, array $data = []): string
    {
        return CmsCategoryTypeEnum::fromValue($data['type'] ?? '')?->desc() ?? '';
    }

    /**
     * 获取栏目类型配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getTypeColorAttr(mixed $value = null, array $data = []): string
    {
        return (CmsCategoryTypeEnum::fromValue($data['type'] ?? '') ?? CmsCategoryTypeEnum::NORMAL)->color();
    }

    /**
     * 获取显示状态描述
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusDescAttr(mixed $value = null, array $data = []): string
    {
        return isset($data['status']) ? CmsStatusEnum::from((int) $data['status'])->desc() : '';
    }

    /**
     * 获取显示状态配色档位
     *
     * @param mixed $value 字段原始值（框架传入，未使用）
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusColorAttr(mixed $value = null, array $data = []): string
    {
        return CmsStatusEnum::from((int) ($data['status'] ?? CmsStatusEnum::HIDDEN->value))->color();
    }
}
