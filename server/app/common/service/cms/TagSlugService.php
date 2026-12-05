<?php

declare(strict_types=1);

namespace app\common\service\cms;

/**
 * 标签的 URL 别名
 *
 * 中文标签名直接进 URL 会被编码成一长串 %E5%AF%B9%E8%AF%9D，既不好看也不好分享，
 * 所以给已有标签配一份可读别名，没配的回退 tag-<id>，保证任何标签都能落到一个地址上。
 *
 * 前台路由与后台「访问」链接共用这一份，避免两边拼出来的地址不一样。
 */
class TagSlugService
{
    /**
     * 标签名 => URL 别名
     *
     * @var array<string, string>
     */
    public const SLUGS = [
        '对话'     => 'duihua',
        '图像'     => 'tuxiang',
        '效率'     => 'xiaolv',
        '中文'     => 'zhongwen',
        '视频'     => 'shipin',
        '新品'     => 'xinpin',
        'AI笔记'   => 'ai-biji',
        '写作助手' => 'xiezuo-zhushou',
        '语音转写' => 'yuyin-zhuanxie',
    ];

    /**
     * 取标签的 URL 别名
     *
     * @param string $name
     * @param int    $id
     * @return string
     */
    public static function of(string $name, int $id): string
    {
        return self::SLUGS[$name] ?? 'tag-' . $id;
    }
}