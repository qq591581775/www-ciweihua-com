<?php

declare(strict_types=1);

namespace app\common\service\security;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * 富文本安全清洗
 *
 * 编辑器正文在入库前统一走白名单：只保留排版与媒体需要的标签，
 * 去掉脚本、事件属性、iframe 与 javascript: 链接，避免前台 v-html 直接执行恶意内容。
 */
class HtmlSanitizerService
{
    /**
     * 允许保留的标签
     *
     * 不引入 iframe / object / embed / form，正文里出现这些一律丢弃；
     * 需要嵌入视频时走链接或站外播放页，不在正文里放可执行容器。
     */
    private const ELEMENTS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'caption',
        'a', 'img', 'figure', 'figcaption', 'hr', 'div', 'span',
        'sub', 'sup', 'small',
    ];

    /**
     * 标签允许的属性
     */
    private const ATTRIBUTES = [
        'a'      => ['href', 'title', 'target', 'rel'],
        'img'    => ['src', 'alt', 'title', 'width', 'height'],
        'div'    => ['class'],
        'span'   => ['class'],
        'p'      => ['class'],
        'pre'    => ['class'],
        'code'   => ['class'],
        'table'  => ['class'],
        'th'     => ['class', 'colspan', 'rowspan'],
        'td'     => ['class', 'colspan', 'rowspan'],
        'figure' => ['class'],
    ];

    /**
     * 清洗一段用户可编辑的 HTML
     *
     * @param string|null $html
     * @return string
     */
    public static function clean(?string $html): string
    {
        $html = trim((string) $html);
        if ('' === $html) {
            return '';
        }

        $sanitizer = new HtmlSanitizer(self::config());

        return trim(self::secureExternalLinks($sanitizer->sanitize($html)));
    }

    /**
     * 站外链接补 nofollow
     *
     * 清洗器已给所有链接强制 noopener noreferrer；站外地址再追加 nofollow，
     * 避免正文里的外部链接把权重带走。
     *
     * @param string $html
     * @return string
     */
    private static function secureExternalLinks(string $html): string
    {
        return (string) preg_replace_callback('~<a\b[^>]*>~i', static function (array $match): string {
            $tag = $match[0];
            if (!preg_match('~href\s*=\s*["\'](?:https?:)?//~i', $tag)) {
                return $tag;
            }

            if (preg_match('~rel\s*=\s*["\']([^"\']*)~i', $tag, $rel)) {
                if (str_contains(strtolower($rel[1]), 'nofollow')) {
                    return $tag;
                }

                return (string) preg_replace(
                    '~rel\s*=\s*["\'][^"\']*["\']~i',
                    'rel="' . trim($rel[1] . ' nofollow') . '"',
                    $tag,
                    1
                );
            }

            return (string) preg_replace('~>$~', ' rel="nofollow">', $tag, 1);
        }, $html);
    }

    /**
     * 清洗配置：显式白名单，避免 catch-all 把危险标签带进来
     *
     * @return HtmlSanitizerConfig
     */
    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig())
            ->withMaxInputLength(2_000_000)
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['http', 'https'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element, self::ATTRIBUTES[$element] ?? []);
        }

        return $config;
    }
}
