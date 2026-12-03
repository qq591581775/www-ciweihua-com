<?php

declare(strict_types=1);

namespace app\common\enum;

/**
 * 终端枚举
 *
 * 统一管理系统全部终端的标识、名称、产物目录、API 前缀。
 * 后端路由与各终端前端配置均以此枚举为准，
 * 新增终端只需在此追加一个 case，无需散落修改各处硬编码。
 *
 * `*_token.terminal` / `*_log.terminal` 统一存本枚举的英文 value，
 * 不再接受 1/2/3 这类数字；历史数据已在迁移时转成对应的终端值。
 */
enum TerminalEnum: string
{
    case ADMIN    = 'admin';     // 平台端
    case PC       = 'pc';        // 软件端
    case WEB      = 'web';       // 网页端
    case WEAPP    = 'weapp';     // 微信小程序
    case OFFICIAL = 'official';  // 公众号
    case H5       = 'h5';        // H5
    case IOS      = 'ios';       // iOS
    case ANDROID  = 'android';   // Android

    /**
     * 终端中文名
     */
    public function label(): string
    {
        return match ($this) {
            self::ADMIN    => '平台端',
            self::PC       => '软件端',
            self::WEB      => '网页端',
            self::WEAPP    => '微信小程序',
            self::OFFICIAL => '公众号',
            self::H5       => 'H5',
            self::IOS      => 'iOS',
            self::ANDROID  => 'Android',
        };
    }

    /**
     * 前端构建产物目录（public/ 下的子目录名）
     *
     * 用户侧的微信小程序、公众号、H5、iOS、Android 共用同一套 UniApp 源码，
     * 产物统一落在 public/wap；软件端与网页端各自独立。
     */
    public function dir(): string
    {
        return match ($this) {
            self::WEAPP, self::OFFICIAL, self::H5, self::IOS, self::ANDROID => 'wap',
            default => $this->value,
        };
    }

    /**
     * 后端 API 模块前缀（URL 首段）
     *
     * 全系统仅两类接口：adminapi（B 端，管理后台）与 api（C 端，用户侧）。
     * 各终端不再单独建 API 模块，统一走 adminapi / api。
     */
    public function apiPrefix(): string
    {
        return match ($this) {
            self::PC, self::WEB, self::WEAPP, self::OFFICIAL, self::H5, self::IOS, self::ANDROID => 'api',
            default => 'adminapi',
        };
    }

    /**
     * 登录实体类型（决定登录时查哪张账号表）
     *
     * 全系统只有两张账号表：B 端一律 admin，C 端一律 user。
     */
    public function loginEntity(): string
    {
        return match ($this) {
            self::PC, self::WEB, self::WEAPP, self::OFFICIAL, self::H5, self::IOS, self::ANDROID => 'user',
            default => 'admin',
        };
    }

    /**
     * 是否需要登录鉴权
     */
    public function needLogin(): bool
    {
        return match ($this) {
            self::PC, self::WEB, self::WEAPP, self::OFFICIAL, self::H5, self::IOS, self::ANDROID => false,
            default => true,
        };
    }

    /**
     * 终端标签配色档位（primary/success/info/warning/danger）
     *
     * 按渠道分组，尽量让常用终端在列表里一眼可分：
     * 平台端蓝、软件端绿、网页/H5 灰、微信系绿/橙、公众号橙、iOS 红、Android 蓝。
     */
    public function color(): string
    {
        return match ($this) {
            self::ADMIN    => 'primary',
            self::PC       => 'success',
            self::WEB      => 'info',
            self::WEAPP    => 'success',
            self::OFFICIAL => 'warning',
            self::H5       => 'info',
            self::IOS      => 'danger',
            self::ANDROID  => 'primary',
        };
    }

    /**
     * 全部终端选项（供后台下拉与映射使用）
     *
     * @return array
     */
    public static function options(): array
    {
        return array_map(fn (self $t) => [
            'value'      => $t->value,
            'label'      => $t->label(),
            'dir'        => $t->dir(),
            'api_prefix' => $t->apiPrefix(),
            'need_login' => $t->needLogin(),
        ], self::cases());
    }

    /**
     * 终端值列表
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * 用户侧终端值列表（不含平台后台）
     *
     * @return array<int, string>
     */
    public static function userValues(): array
    {
        return array_values(array_map(
            fn (self $case) => $case->value,
            array_filter(self::cases(), fn (self $case) => 'user' === $case->loginEntity())
        ));
    }

    /**
     * 带配色档位的终端选项
     *
     * @param bool $userOnly 只返回用户侧终端
     * @return array
     */
    public static function colorOptions(bool $userOnly = false): array
    {
        $cases = $userOnly
            ? array_filter(self::cases(), fn (self $case) => 'user' === $case->loginEntity())
            : self::cases();

        return array_values(array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'color' => $case->color(),
        ], $cases));
    }

    /**
     * 按纯英文 value 解析终端
     *
     * 只接受本枚举的值，不再兼容历史数字。
     *
     * @param mixed $terminal
     * @return self|null
     */
    public static function fromValue(mixed $terminal): ?self
    {
        if ($terminal instanceof self) {
            return $terminal;
        }
        if (!is_scalar($terminal)) {
            return null;
        }

        $raw = strtolower(trim((string) $terminal));

        return '' === $raw ? null : self::tryFrom($raw);
    }

    /**
     * 归一为英文 value；无法识别时返回 null
     *
     * @param mixed $terminal
     * @return string|null
     */
    public static function normalize(mixed $terminal): ?string
    {
        return self::fromValue($terminal)?->value;
    }
}
