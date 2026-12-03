<?php

namespace app\common\logic\sys;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\sys\SysConfig;
use think\facade\Cache;
use think\facade\Config;

/**
 * 系统配置逻辑（对应 sys_config 表，按 group 分组）
 */
class SysConfigLogic extends BaseLogic
{
    /**
     * 系统设置字段表：请求/响应键 => [分组, 配置名, 未设置时的缺省值]
     *
     * 值类型不再写死在这里，统一从 sys_config.type 字段读取（getKind()）。
     * 值类型取值：text 原样存取；file 入库去域名、出库拼域名；html 富文本，按域名清洗；
     * int 按整数取；array 原样存数组；json 按 JSON 字符串存取；bool 按开关存取。
     *
     * 配置按 group 分组落库，后台「系统设置」按 5 个选项卡分卡：
     *   基础配置 → site 组；平台配置 → admin 组；web配置 → web 组；
     *   wap配置 → wap 组；上传配置 → file 组。
     * 每卡只提交自己那几项，写入按请求里出现的键局部进行。
     */
    private const WEBSITE_FIELDS = [
        // 基础配置（site 组）
        'name'                    => ['site', 'name', ''],
        'version'                 => ['site', 'version', ''],
        'title'                   => ['site', 'title', ''],
        'logo'                    => ['site', 'logo', '/static/image/web_logo.png'],
        'favicon'                 => ['site', 'favicon', '/favicon.ico'],
        'url'                     => ['site', 'url', ''],
        'site_open'               => ['site', 'site_open', 1],
        'desc'                    => ['site', 'desc', ''],
        'keywords'                => ['site', 'keywords', ''],
        'unique_identification'   => ['site', 'unique_identification', ''],
        'admin_token'             => ['site', 'admin_token', ''],
        'user_token'              => ['site', 'user_token', ''],
        'default_image_qq_group'          => ['site', 'default_image_qq_group', ''],
        'default_image_customer_service'  => ['site', 'default_image_customer_service', ''],
        'default_image_menu_admin'        => ['site', 'default_image_menu_admin', ''],
        'default_image_menu_role'         => ['site', 'default_image_menu_role', ''],
        'default_image_menu_dept'         => ['site', 'default_image_menu_dept', ''],
        'default_image_menu_dict'         => ['site', 'default_image_menu_dict', ''],
        'default_image_menu_auth'         => ['site', 'default_image_menu_auth', ''],
        'default_image_menu_web'          => ['site', 'default_image_menu_web', ''],
        'default_image_menu_file'         => ['site', 'default_image_menu_file', ''],

        // 平台配置（admin 组）
        'admin_title'       => ['admin', 'title', ''],
        'admin_logo'        => ['admin', 'logo', '/static/image/backend_logo.png'],
        'admin_favicon'     => ['admin', 'favicon', '/favicon.ico'],
        'admin_login_image' => ['admin', 'login_image', '/static/image/login_image.png'],
        'default_image_admin_avatar' => ['admin', 'default_image_admin_avatar', ''],

        // web配置（web 组）
        'web_favicon'  => ['web', 'web_favicon', '/favicon.ico'],
        'web_logo'     => ['web', 'web_logo', '/static/image/web_logo.png'],
        'web_title'    => ['web', 'web_title', ''],
        'web_name'     => ['web', 'name', ''],

        // wap配置（wap 组）
        'wap_name'     => ['wap', 'wap_name', ''],
        'wap_favicon'  => ['wap', 'wap_favicon', '/favicon.ico'],
        'wap_logo'     => ['wap', 'wap_logo', '/static/image/wap_logo.png'],

        // 上传配置（file 组）
        'file_image'   => ['file', 'file_image', ''],
        'file_video'   => ['file', 'file_video', ''],
        'file_file'    => ['file', 'file_file', ''],
        // 上传大小限制（单位 MB，0 表示不限制）
        'file_image_size' => ['file', 'file_image_size', 0],
        'file_video_size' => ['file', 'file_video_size', 0],
        'file_file_size'  => ['file', 'file_file_size', 0],

        // 缩略图（file 组）
        'thumb_open'   => ['file', 'thumb_open', 0],
        'thumb_width'  => ['file', 'thumb_width', 200],
        'thumb_height' => ['file', 'thumb_height', 200],
        'thumb_crop'   => ['file', 'thumb_crop', 1],

        // 水印（file 组）
        'watermark_open'     => ['file', 'watermark_open', 0],
        'watermark_type'     => ['file', 'watermark_type', 'text'],
        'watermark_content'  => ['file', 'watermark_content', ''],
        'watermark_position' => ['file', 'watermark_position', 'bottom_right'],
        'watermark_opacity'  => ['file', 'watermark_opacity', 30],

        // 备案配置（beian 组）
        'beian_icp'      => ['beian', 'icp', ''],
        'beian_police'   => ['beian', 'police', ''],
        'beian_icp_link' => ['beian', 'icp_link', ''],
        'beian_copyright' => ['beian', 'copyright', ''],
    ];

    /**
     * 用户配置字段表：注册、登录与默认头像
     *
     * 这组键只服务后台「用户配置」页，与网站设置分开读写，避免把站点键混进来。
     */
    private const USER_CONFIG_FIELDS = [
        'user_avatar'     => ['default_image', 'user_avatar', '/static/image/default_avatar.png'],
        'gift_score'      => ['register', 'gift_score', 0],
        'coerce_mobile'   => ['login', 'coerce_mobile', 0],
        'login_agreement' => ['login', 'login_agreement', 1],
    ];

    /**
     * 工作台趋势图统计天数
     */
    public const WORKBENCH_TREND_DAYS = 15;

    /**
     * 后台基础配置（仅平台后台，供登录页 / 后台壳下发品牌信息）
     *
     * 响应键是中性的 favicon / logo / login_image，平台后台直接读 admin 组的
     * 展示项，前端无需判断键前缀。
     *
     * @param string $terminal 终端键（保留签名，目前仅 admin）
     * @return array
     */
    public static function getConfig(string $terminal): array
    {
        return [
            // 文件域名
            'oss_domain'       => SysFileLogic::getFileUrl(),

            // 站点名称（通用）
            'name'             => self::get('site', 'name', 'Movesay'),
            // 站点图标：未设置时用仓库根 public/favicon.ico
            'favicon'          => SysFileLogic::getFileUrl(self::get('admin', 'favicon', '/favicon.ico')),
            // 侧边栏 logo
            'logo'             => SysFileLogic::getFileUrl(self::get('admin', 'logo', '/static/image/backend_logo.png')),
            // 登录页广告图
            'login_image'      => SysFileLogic::getFileUrl(self::get('admin', 'login_image', '/static/image/login_image.png')),
            // 版权信息
            'copyright_config' => self::get('copyright', 'config', []),
            // 版本号
            'version'          => config('site.version'),
        ];
    }

    /**
     * 根据类型获取字典类型（核心没有字典表，恒为空集合）
     *
     * @param mixed $type
     */
    public static function getDictByType($type)
    {
        return [];
    }

    /**
     * 获取系统设置（site / admin / web / wap / file 五组配置）
     *
     * @return array
     */
    public static function getWebsiteConfig(): array
    {
        $data = [];
        foreach (self::WEBSITE_FIELDS as $key => [$group, $name, $default]) {
            $value = self::get($group, $name, $default);
            $data[$key] = self::castOut(self::getKind($group, $name), $value);
        }

        // 存储方式：读写 storage.default，与集成中心保持单一数据源
        $data['storage_default'] = (string) self::get('storage', 'default', 'local');

        return $data;
    }

    /**
     * 获取用户配置
     *
     * @return array
     */
    public static function getUserConfig(): array
    {
        $data = [];
        foreach (self::USER_CONFIG_FIELDS as $key => [$group, $name, $default]) {
            $value = self::get($group, $name, $default);
            $data[$key] = self::castOut(self::getKind($group, $name), $value);
        }

        return $data;
    }

    /**
     * 设置用户配置（只写请求里出现的键）
     *
     * @param array $params
     * @return bool
     */
    public static function setUserConfig(array $params): bool
    {
        foreach (self::USER_CONFIG_FIELDS as $key => [$group, $name]) {
            if (!array_key_exists($key, $params)) {
                continue;
            }

            self::set($group, $name, self::castIn(self::getKind($group, $name), $params[$key]));
        }

        return true;
    }

    /**
     * 设置系统设置
     *
     * 后台按 5 个选项卡分卡保存，每卡只提交本卡的键，这里按请求里出现的键局部写入，没提交的不受影响。
     *
     * @param array $params
     * @return bool
     */
    public static function setWebsiteConfig(array $params): bool
    {
        foreach (self::WEBSITE_FIELDS as $key => [$group, $name]) {
            if (!array_key_exists($key, $params)) {
                continue;
            }

            $kind  = self::getKind($group, $name);
            $value = $params[$key];
            if (('json' === $kind || 'array' === $kind) && !is_array($value)) {
                throw new BusinessException('参数异常');
            }

            self::set($group, $name, self::castIn($kind, $value));
        }

        // 存储方式：同步到 storage.default（与集成中心单一数据源）
        if (array_key_exists('storage_default', $params)) {
            self::set('storage', 'default', (string) $params['storage_default']);
        }

        return true;
    }

    /**
     * 站点配置
     *
     * 网页端启动时从这一个接口取「站点自己的信息」：站点名、logo、登录方式、协议、备案来自
     * sys_config，配色取核心内置的 config/mobile.php。
     *
     * @param int $terminal 终端（保留参数形态以兼容调用方，实际未使用）
     * @return array
     */
    public static function getSiteConfig(int $terminal = 0): array
    {
        return [
            // 文件域名，前端拼图片用
            'domain'         => SysFileLogic::getFileUrl(),
            'version'        => config('site.version'),
            // 站点信息（web 组专用项 + site 组通用项，响应键保持 web_* 兼容前端）
            'website'        => [
                // 网站名称：web 组专用，未配置时回落 site 组通用名，再回落 'Movesay'
                'name'         => self::get('web', 'name', self::get('site', 'name', 'Movesay')),
                'web_logo'     => SysFileLogic::getFileUrl(self::get('web', 'web_logo', '/static/image/web_logo.png')),
                'web_favicon'  => SysFileLogic::getFileUrl(self::get('web', 'web_favicon', '/favicon.ico')),
                'web_title'    => self::get('web', 'web_title', self::get('site', 'title', '')),
                'web_desc'     => self::get('site', 'desc', ''),
                'web_keywords' => self::get('site', 'keywords', ''),
            ],
            // 配色：取移动端内置常量，端上不会拿到空配色
            'style'          => self::getSiteStyle(),
            // 站点导航（头部/底部菜单）：核心没有导航表，恒为空数组，前端回落内置菜单
            'nav'            => [],
            // 站点统计（网页端埋点）
            'siteStatistics' => [
                'clarity_code' => self::get('siteStatistics', 'clarity_code'),
            ],
            // 备案信息
            'copyright'      => self::get('copyright', 'config', []),
            'admin_url'      => request()->domain() . '/admin',
        ];
    }

    /**
     * 政策协议
     *
     * @param string $type
     * @return array
     */
    public static function getSitePolicy(string $type): array
    {
        return [
            'title'   => self::get('agreement', $type . '_title', ''),
            'content' => self::get('agreement', $type . '_content', ''),
        ];
    }

    /**
     * 系统风格（内置配色）
     *
     * 直接取核心常量，不再读 theme_page。
     *
     * @param int $terminal 终端（保留参数形态以兼容调用方，实际未使用）
     * @return array
     */
    public static function getSiteStyle(int $terminal = 0): array
    {
        $style = config('mobile.tabbar_style', []);

        return is_array($style) ? $style : [];
    }

    /**
     * 清除系统缓存
     *
     * 对应原 SysCacheLogic。
     */
    public static function clearCache(): void
    {
        self::$typeMap = null;
        Cache::clear();
        del_target_dir(app()->getRootPath() . 'runtime/file', true);
    }

    /**
     * 工作台数据
     *
     * 对应原 SysWorkbenchLogic。核心只有账号 / 权限 / 配置 / 素材四类数据，
     * 没有用户、订单与流量表，因此概览与趋势一律来自真实表，取不到源的指标不占位。
     * 服务器环境与版本信息已迁到「维护 > 系统信息」独立页面，工作台不再返回。
     *
     * @return array
     */
    public static function workbench(): array
    {
        return [
            // 今日与累计
            'overview' => self::workbenchOverview(),
            // 常用功能
            'menu'     => self::workbenchMenu(),
            // 近15日趋势
            'trend'    => self::workbenchTrend(),
        ];
    }

    /**
     * 工作台-常用功能：url 与 admin_menu 的真实路由一致，图标沿用菜单表那套 element 图标
     *
     * @return array
     */
    public static function workbenchMenu(): array
    {
        return [
            ['name' => '管理员列表', 'icon' => 'el-icon-User', 'url' => '/manage/admin'],
            ['name' => '角色管理', 'icon' => 'el-icon-Female', 'url' => '/manage/role'],
            ['name' => '菜单管理', 'icon' => 'el-icon-Operation', 'url' => '/manage/menu'],
            ['name' => '登录设备', 'icon' => 'el-icon-Key', 'url' => '/manage/token'],
            ['name' => '素材管理', 'icon' => 'el-icon-PictureRounded', 'url' => '/sys/file'],
            ['name' => '系统设置', 'icon' => 'el-icon-InfoFilled', 'url' => '/sys/config'],
        ];
    }

    /**
     * 工作台-今日与累计：指标取自本站真实业务表（用户 / 文章 / 评论 / 留言）
     *
     * @return array
     */
    public static function workbenchOverview(): array
    {
        $today = date('Y-m-d 00:00:00');

        $metrics = [
            ['label' => '用户总数', 'model' => \app\common\model\user\User::class],
            ['label' => '文章总数', 'model' => \app\common\model\cms\CmsArticle::class],
            ['label' => '评论总数', 'model' => \app\common\model\cms\CmsComment::class],
            ['label' => '留言总数', 'model' => \app\common\model\cms\CmsGuestbook::class],
        ];

        $items = [];
        foreach ($metrics as $metric) {
            /** @var class-string $model */
            $model        = $metric['model'];
            $items[]      = [
                'label' => $metric['label'],
                'today' => (int) $model::where('create_time', '>=', $today)->count(),
                'total' => (int) $model::count(),
            ];
        }

        return [
            'time'  => datetime(),
            'items' => $items,
        ];
    }

    /**
     * 工作台-近15日趋势：按用户注册时间统计每日新增
     *
     * @return array
     */
    public static function workbenchTrend(): array
    {
        $days = [];
        for ($i = self::WORKBENCH_TREND_DAYS - 1; $i >= 0; --$i) {
            $days[] = date('Y-m-d', strtotime("-$i day"));
        }

        $counts = [];
        $rows   = \app\common\model\user\User::where('create_time', '>=', $days[0] . ' 00:00:00')
            ->field('DATE(create_time) AS day, COUNT(*) AS num')
            ->group('day')
            ->select()
            ->toArray();
        foreach ($rows as $row) {
            $counts[(string) $row['day']] = (int) $row['num'];
        }

        return [
            'date'   => array_map(fn(string $day): string => date('m/d', strtotime($day)), $days),
            'series' => [
                [
                    'name' => '新增用户',
                    'data' => array_map(fn(string $day): int => $counts[$day] ?? 0, $days),
                ],
            ],
        ];
    }

    /**
     * 把 sys_config 全表注册进 config()
     *
     * 注册后全局按点语法直接读取库里的值：config('<group>.<name>')，如 config('site.name')
     *
     * 三个接口应用、php think 指令、队列进程共用同一份启动快照，不用逐处查表。
     * 只在启动时查这一次全表；表里有的键覆盖配置文件同键，配置文件独有的键保留。
     * 顶级键统一转小写，因为框架的 config('X.y') 会把首段 X 转小写。
     *
     * 库不可用（未安装、迁移中、连不上）时静默跳过：让站点照常起来，
     * 而不是一个配置读取把整站拖崩。
     */
    public static function registerConfig(): void
    {
        self::$typeMap = null;

        try {
            $rows = SysConfig::field('group,name,value')->select()->toArray();
        } catch (\Throwable) {
            return;
        }

        $direct = [];
        foreach ($rows as $row) {
            $group = (string) $row['group'];
            $name  = (string) $row['name'];
            $value = self::decode($row['value']);

            $direct[strtolower($group)][$name] = $value;
        }

        if (empty($direct)) {
            return;
        }

        // 每个顶级键单独合并，保留配置文件中同名的其他键。
        // 顶级键用原始数组取，不能走 config()（它会先把首段转小写）。
        $all = Config::get();
        foreach ($direct as $root => $names) {
            $current = $all[$root] ?? null;
            $merged  = is_array($current) ? array_merge($current, $names) : $names;
            Config::set($merged, $root);
        }
    }

    /**
     * 设置配置值（原 SysConfigService::set）
     *
     * @param string $group 配置分组（如 storage / website / sms）
     * @param string $name  配置名
     * @param mixed  $value 配置值，数组按 JSON 入库
     * @return mixed
     */
    public static function set(string $group, string $name, $value)
    {
        $original = $value;
        if (\is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        $data = SysConfig::where(['group' => $group, 'name' => $name])->findOrEmpty();

        if ($data->isEmpty()) {
            SysConfig::create([
                'group'  => $group,
                'name'   => $name,
                'value'  => $value,
            ]);
        } else {
            $data->value = $value;
            $data->save();
        }

        self::syncConfig($group, $name, $original);

        // 返回原始值
        return $original;
    }

    /**
     * 写库后同步 config() 快照，同请求内的点语法路径才拿得到新值
     *
     * 写直接路径（config('<group>.<name>')）。
     * Config::set 的具名形式是「整组替换」，
     * 所以先取回本组再改单个键，否则会把同组其他键一起抹掉。
     */
    private static function syncConfig(string $group, string $name, mixed $value): void
    {
        $all = Config::get();
        $root = strtolower($group);
        $groupData = (array) ($all[$root] ?? []);
        $groupData[$name] = $value;
        Config::set($groupData, $root);
    }

    /**
     * 获取配置值（原 SysConfigService::get）
     *
     * @param string $group         配置分组
     * @param string $name          配置名，空则取该分组全部
     * @param mixed  $default_value 缺省值
     * @return mixed
     */
    public static function get(string $group, string $name = '', $default_value = null)
    {
        $root = strtolower($group);

        if (!empty($name)) {
            $query = SysConfig::where(['group' => $group, 'name' => $name]);
            $value = self::decode($query->value('value'));

            if ($value) {
                return $value;
            }
            // 返回特殊值 0 '0'
            if (0 === $value || '0' === $value) {
                return $value;
            }
            // 返回默认值
            if (null !== $default_value) {
                return $default_value;
            }

            // 返回启动时注册进 config() 的全局快照
            return config($root . '.' . $name);
        }

        // 取某个类型下的所有name的值
        $rows = SysConfig::where('group', $group)->column('value', 'name');
        $data = [];
        foreach ($rows as $k => $v) {
            $data[$k] = self::decode($v);
        }

        if ($data) {
            return $data;
        }

        return null;
    }

    /**
     * 值类型缓存：group.name => type，进程内只查一次全表
     *
     * registerConfig() / clearCache() 会重置，避免跨请求/测试读到陈旧映射。
     */
    private static ?array $typeMap = null;

    /**
     * 读取 sys_config.type 全表映射
     *
     * @return array<string, array<string, string>>
     */
    private static function typeMap(): array
    {
        if (null !== self::$typeMap) {
            return self::$typeMap;
        }

        self::$typeMap = [];
        try {
            foreach (SysConfig::field('group,name,type')->select()->toArray() as $row) {
                $group              = (string) $row['group'];
                $name               = (string) $row['name'];
                self::$typeMap[$group][$name] = (string) $row['type'];
            }
        } catch (\Throwable) {
            // 库不可用：保留空映射，getKind() 全部回落 text
        }

        return self::$typeMap;
    }

    /**
     * 取某配置的值类型（存库的 type），缺失回落 text
     */
    private static function getKind(string $group, string $name): string
    {
        return self::typeMap()[$group][$name] ?? 'text';
    }

    /**
     * 出库转换：库里的原始值按类型转成接口/前端消费的形态
     *
     * @param mixed $value
     * @return mixed
     */
    private static function castOut(string $kind, mixed $value): mixed
    {
        return match ($kind) {
            'file'  => SysFileLogic::getFileUrl((string) $value),
            'html'  => get_file_domain((string) $value),
            'int'   => (int) $value,
            'bool'  => (bool) $value,
            'array' => is_array($value) ? $value : (json_decode((string) $value, true) ?: []),
            'json'  => is_array($value) ? $value : (json_decode((string) $value, true) ?: []),
            default => $value,
        };
    }

    /**
     * 入库转换：接口/前端传入的值按类型转成落库形态
     *
     * @param mixed $value
     * @return mixed
     */
    private static function castIn(string $kind, mixed $value): mixed
    {
        return match ($kind) {
            'file'  => SysFileLogic::setFileUrl((string) $value),
            'html'  => clear_file_domain((string) $value),
            'int'   => (int) $value,
            'bool'  => $value ? 1 : 0,
            'array' => $value,
            'json'  => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    /**
     * 解码库里的值，JSON 存的原样还原，非 JSON 与 null 不动（原 SysConfigService::decode）
     */
    private static function decode(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $json = json_decode($value, true);

        return JSON_ERROR_NONE === json_last_error() ? $json : $value;
    }
}
