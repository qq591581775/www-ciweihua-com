<?php

declare(strict_types=1);

namespace app\common\validate\cms;

use app\common\model\cms\CmsGuestbook;

class CmsGuestbookValidate extends \app\BaseValidate
{
    protected $rule = [
        'id'      => 'require|checkGuestbook',
        'name'    => 'require|length:1,60',
        'contact' => 'max:120',
        'content' => 'require|length:1,1000',
        'reply'   => 'require|length:1,1000',
    ];

    protected $message = [
        'id.require'     => '参数缺失',
        'name.require'   => '请填写留言人',
        'name.length'    => '留言人长度须在1-60位字符',
        'contact.max'    => '联系方式长度不能超过120',
        'content.require' => '请填写留言内容',
        'content.length'  => '留言内容长度须在1-1000位字符',
        'reply.require'  => '请填写回复内容',
        'reply.length'   => '回复内容长度须在1-1000位字符',
    ];

    public function sceneLists(): self
    {
        return $this->only(['id', 'name', 'status', 'page_no', 'page_size', 'sort_field', 'sort_order'])
            ->remove('id', 'require|checkGuestbook')
            ->remove('name', 'require|length')
        ;
    }

    public function sceneDetail(): self
    {
        return $this->only(['id']);
    }
    public function sceneAdd(): self
    {
        return $this->only(['name', 'contact', 'content']);
    }
    public function sceneReply(): self
    {
        return $this->only(['id', 'reply']);
    }
    public function sceneDelete(): self
    {
        return $this->only(['id']);
    }

    public function checkGuestbook(mixed $value = null): bool|string
    {
        $ids = array_values(array_filter(array_map('intval', (array) $value)));
        if (empty($ids)) {
            return '参数缺失';
        }
        return CmsGuestbook::whereIn('id', $ids)->count() === count($ids) ? true : '留言不存在';
    }
}
