<?php

declare(strict_types=1);

namespace tests\unit\common\logic\sys;

use app\common\exception\BusinessException;
use app\common\logic\sys\SysConfigLogic;
use app\common\logic\sys\SysFileLogic;
use app\common\model\sys\SysConfig;
use tests\TestCase;

/**
 * 系统配置逻辑测试
 *
 * SysConfigLogic 全是静态方法；set/get、setWebsiteConfig 会写 sys_config
 * 并同步 config() 内存快照，事务回滚清库后需重新 registerConfig() 还原内存快照。
 */
class SysConfigLogicTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        // 库已回滚，重新从库读全表覆盖 config()，还原 set() 等对内存快照的污染
        SysConfigLogic::registerConfig();
    }

    public function testGetConfigReturnsBaseKeys(): void
    {
        $config = SysConfigLogic::getConfig('admin');

        $this->assertArrayHasKey('oss_domain', $config);
        $this->assertArrayHasKey('name', $config);
        $this->assertArrayHasKey('favicon', $config);
        $this->assertArrayHasKey('logo', $config);
        $this->assertArrayHasKey('login_image', $config);
        $this->assertArrayHasKey('copyright_config', $config);
        $this->assertArrayHasKey('version', $config);
        $this->assertIsString($config['name']);
    }

    public function testGetDictByTypeReturnsEmpty(): void
    {
        $this->assertSame([], SysConfigLogic::getDictByType('gender'));
    }

    public function testGetWebsiteConfigReturnsAllFields(): void
    {
        $data = SysConfigLogic::getWebsiteConfig();

        foreach (
            [
            'name', 'version', 'title', 'logo', 'favicon', 'url', 'site_open', 'desc', 'keywords',
            'unique_identification', 'admin_token', 'user_token',
            'admin_title', 'admin_logo', 'admin_favicon', 'admin_login_image',
            'web_favicon', 'web_logo', 'web_title', 'web_name',
            'wap_name', 'wap_favicon', 'wap_logo',
            'file_image', 'file_video', 'file_file',
            'file_image_size', 'file_video_size', 'file_file_size',
            'thumb_open', 'thumb_width', 'thumb_height', 'thumb_crop',
            'watermark_open', 'watermark_type', 'watermark_content', 'watermark_position', 'watermark_opacity',
            'storage_default',
            'beian_icp', 'beian_police', 'beian_icp_link', 'beian_copyright',
            ] as $key
        ) {
            $this->assertArrayHasKey($key, $data, "缺少键 {$key}");
        }
    }

    public function testSetWebsiteConfigWritesOnlySubmittedKeys(): void
    {
        $faviconBefore = SysConfig::where(['group' => 'admin', 'name' => 'favicon'])->value('value');

        SysConfigLogic::setWebsiteConfig([
            'name'      => '测试站点',
            'web_title' => '测试网页端标题',
        ]);

        $this->assertSame('测试站点', SysConfig::where(['group' => 'site', 'name' => 'name'])->value('value'));
        $this->assertSame('测试网页端标题', SysConfig::where(['group' => 'web', 'name' => 'web_title'])->value('value'));
        // 未提交的键不受影响：admin.favicon 保持原值（该组属于「平台配置」卡，本次未提交不写入）
        $this->assertSame($faviconBefore, SysConfig::where(['group' => 'admin', 'name' => 'favicon'])->value('value'));
    }

    public function testSetWebsiteConfigRejectsNonArrayForJsonKind(): void
    {
        $this->expectException(BusinessException::class);
        SysConfigLogic::setWebsiteConfig([
            'file_image' => '不是数组',
        ]);
    }

    public function testGetWebsiteConfigCastsByDbType(): void
    {
        // type 列驱动出库转换：int 转整数、bool 转布尔、file 拼域名、json 解码数组
        $data = SysConfigLogic::getWebsiteConfig();

        $this->assertIsInt($data['site_open']);
        $this->assertIsInt($data['thumb_width']);
        // file 类出库补全域名，仍以原路径结尾
        $this->assertStringEndsWith('web_logo.png', $data['web_logo']);
        // json 类（admin_token）解码为数组
        $this->assertIsArray($data['admin_token']);
    }

    public function testSetWebsiteConfigCastsByDbType(): void
    {
        // bool 类型入库转 0/1
        SysConfigLogic::setWebsiteConfig([
            'site_open' => false,
            'thumb_width' => '300',
        ]);

        $this->assertSame('0', SysConfig::where(['group' => 'site', 'name' => 'site_open'])->value('value'));
        $this->assertSame('300', SysConfig::where(['group' => 'file', 'name' => 'thumb_width'])->value('value'));
    }

    public function testGetSiteConfigReturnsWebsiteAndStyle(): void
    {
        $config = SysConfigLogic::getSiteConfig(2);

        $this->assertArrayHasKey('domain', $config);
        $this->assertArrayHasKey('version', $config);
        $this->assertArrayHasKey('website', $config);
        $this->assertArrayHasKey('name', $config['website']);
        $this->assertArrayHasKey('web_logo', $config['website']);
        $this->assertArrayHasKey('style', $config);
        $this->assertArrayHasKey('nav', $config);
        $this->assertArrayHasKey('siteStatistics', $config);
        $this->assertArrayHasKey('copyright', $config);
        $this->assertArrayHasKey('admin_url', $config);
    }

    public function testGetSitePolicyReturnsTitleAndContent(): void
    {
        SysConfigLogic::set('agreement', 'service_title', '服务条款标题');
        SysConfigLogic::set('agreement', 'service_content', '服务条款内容');

        $policy = SysConfigLogic::getSitePolicy('service');

        $this->assertSame('服务条款标题', $policy['title']);
        $this->assertSame('服务条款内容', $policy['content']);
    }

    public function testGetSiteStyleReturnsArray(): void
    {
        $this->assertIsArray(SysConfigLogic::getSiteStyle(2));
    }

    public function testClearCacheRunsWithoutError(): void
    {
        SysConfigLogic::clearCache();
        $this->assertTrue(true);
    }

    public function testWorkbenchReturnsSections(): void
    {
        $workbench = SysConfigLogic::workbench();

        $this->assertArrayHasKey('overview', $workbench);
        $this->assertArrayHasKey('menu', $workbench);
        $this->assertArrayHasKey('trend', $workbench);
        // 服务器环境与版本信息已迁到维护 > 系统信息，工作台不再返回
        $this->assertArrayNotHasKey('version', $workbench);
        $this->assertArrayNotHasKey('server', $workbench);
        $this->assertArrayNotHasKey('env', $workbench);
        $this->assertArrayNotHasKey('auth', $workbench);
    }

    public function testWorkbenchMenuHasSixEntries(): void
    {
        $menu = SysConfigLogic::workbenchMenu();

        $this->assertCount(6, $menu);
        $this->assertSame('管理员列表', $menu[0]['name']);
        $this->assertSame('/manage/admin', $menu[0]['url']);
    }

    public function testWorkbenchOverviewReturnsTimeAndItems(): void
    {
        $overview = SysConfigLogic::workbenchOverview();

        $this->assertArrayHasKey('time', $overview);
        $this->assertArrayHasKey('items', $overview);
        $this->assertIsArray($overview['items']);
    }

    public function testWorkbenchTrendReturnsFifteenDays(): void
    {
        $trend = SysConfigLogic::workbenchTrend();

        $this->assertCount(SysConfigLogic::WORKBENCH_TREND_DAYS, $trend['date']);
        // 趋势按用户注册量统计：一条「新增用户」序列，数据点与日期等长
        $this->assertIsArray($trend['series']);
        $this->assertCount(1, $trend['series']);
        $this->assertSame('新增用户', $trend['series'][0]['name']);
        $this->assertCount(SysConfigLogic::WORKBENCH_TREND_DAYS, $trend['series'][0]['data']);
    }

    public function testSetAndGetRoundTrip(): void
    {
        SysConfigLogic::set('test', 'key', 'value');

        $this->assertSame('value', SysConfigLogic::get('test', 'key'));
        $this->assertSame('value', config('test.key'));
        $this->assertSame('value', SysConfig::where(['group' => 'test', 'name' => 'key'])->value('value'));
    }

    public function testSetStoresArrayAsJson(): void
    {
        SysConfigLogic::set('test', 'arr', ['a' => 1, 'b' => 2]);

        $this->assertSame(['a' => 1, 'b' => 2], SysConfigLogic::get('test', 'arr'));
    }

    public function testGetReturnsGroupAllWhenNameEmpty(): void
    {
        SysConfigLogic::set('test', 'k1', 'v1');
        SysConfigLogic::set('test', 'k2', 'v2');

        $all = SysConfigLogic::get('test');
        $this->assertSame(['k1' => 'v1', 'k2' => 'v2'], $all);
    }

    public function testGetFallsBackToDefaultWhenMissing(): void
    {
        $this->assertSame('fallback', SysConfigLogic::get('not_exists', 'key', 'fallback'));
    }

    public function testSetUpdatesExistingRow(): void
    {
        SysConfigLogic::set('test', 'key', 'first');
        SysConfigLogic::set('test', 'key', 'second');

        $this->assertSame('second', SysConfigLogic::get('test', 'key'));
        $this->assertSame(1, SysConfig::where(['group' => 'test', 'name' => 'key'])->count());
    }

    public function testRegisterConfigMergesIntoProject(): void
    {
        SysConfigLogic::set('site', 'name', '注册测试站');

        SysConfigLogic::registerConfig();

        $this->assertSame('注册测试站', config('site.name'));
        $this->assertNull(config('project.site.name'));
    }

    public function testRegisterConfigKeepsUppercaseGroupReachable(): void
    {
        SysConfigLogic::set('siteStatistics', 'clarity_code', '统计代码测试');

        SysConfigLogic::registerConfig();

        // 框架会把点语法首段转小写，顶级键统一按小写注册
        $this->assertSame('统计代码测试', config('siteStatistics.clarity_code'));
        $this->assertSame('统计代码测试', config('sitestatistics.clarity_code'));
        $this->assertNull(config('project.siteStatistics.clarity_code'));
    }

    public function testGetFileUrlCompletesDomain(): void
    {
        $uri = 'uploads/demo.png';
        $url = SysFileLogic::getFileUrl($uri);

        // CLI 下 request()->domain() 可能为空或本机地址，只断言补全后仍以原路径结尾
        $this->assertStringEndsWith($uri, $url);
        $this->assertNotSame($uri, $url);
    }

    public function testFileUrlKeepsAbsoluteHttp(): void
    {
        $this->assertSame('http://cdn.example.com/a.png', SysFileLogic::getFileUrl('http://cdn.example.com/a.png'));
        $this->assertSame('https://cdn.example.com/a.png', SysFileLogic::getFileUrl('https://cdn.example.com/a.png'));
    }
}
