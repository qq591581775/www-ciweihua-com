<?php

declare(strict_types=1);

namespace tests\unit\common\enum;

use app\common\enum\StatusEnum;
use app\common\enum\TerminalEnum;
use app\common\enum\YesNoEnum;
use app\common\enum\admin\AdminMenuTypeEnum;
use app\common\enum\admin\AdminTokenStatusEnum;
use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsAuditStatusEnum;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\enum\sys\MailSceneEnum;
use app\common\enum\sys\SysFileSourceEnum;
use app\common\enum\sys\SysFileTypeEnum;
use app\common\enum\sys\SysMailDriverEnum;
use app\common\enum\sys\SysSmsDriverEnum;
use app\common\enum\user\UserAddressIsDefaultEnum;
use app\common\enum\user\UserLoginSceneEnum;
use app\common\enum\user\UserNationEnum;
use app\common\enum\user\UserTokenStatusEnum;
use PHPUnit\Framework\TestCase;

/**
 * 枚举批量覆盖测试（第二批）
 *
 * 补齐 BusinessEnumTest / UserEnumTest 尚未覆盖的枚举。这些枚举均为纯函数：
 * desc()/color() 只读自身 case，不连库。分两类断言：
 *   1. 常规枚举（带 EnumTrait）：desc 非空、value 唯一、options 映射自洽；
 *   2. 带专属方法的枚举：逐一覆盖 label/dir/apiPrefix/fromAlive/isMoney/known 等。
 */
class EnumCoverageTest extends TestCase
{
    /**
     * 校验常规枚举三件套自洽（desc 非空 + value 唯一 + options 一致）
     *
     * @param class-string $enumClass 枚举类名
     */
    private function assertBasicEnum(string $enumClass): void
    {
        $cases = $enumClass::cases();
        self::assertNotEmpty($cases, "$enumClass 不应为空枚举");

        $values = [];
        foreach ($cases as $case) {
            self::assertNotSame('', $case->desc(), "$enumClass::{$case->name} 描述不能为空");
            $values[] = $case->value;
        }

        self::assertCount(count($values), array_unique($values), "$enumClass 存在重复 value");

        $options = $enumClass::options();
        self::assertCount(count($cases), $options, "$enumClass options() 数量不一致");
        foreach ($cases as $case) {
            self::assertSame($case->desc(), $options[$case->value], "$enumClass options()[{$case->value}] 不一致");
        }
    }

    /**
     * 校验带配色档位的枚举（color 落入固定档位 + colorOptions 结构一致）
     *
     * @param class-string $enumClass 枚举类名
     */
    private function assertColorEnum(string $enumClass): void
    {
        $validColors = ['success', 'info', 'primary', 'warning', 'error', 'danger'];
        $colorOptions = $enumClass::colorOptions();

        self::assertCount(count($enumClass::cases()), $colorOptions, "$enumClass colorOptions() 数量不一致");
        foreach ($enumClass::cases() as $case) {
            $color = $case->color();
            self::assertContains($color, $validColors, "$enumClass::{$case->name} color() 非法档位");
            $matched = false;
            foreach ($colorOptions as $opt) {
                if ($opt['value'] === $case->value) {
                    self::assertSame($case->desc(), $opt['label'], "$enumClass colorOptions label 不一致");
                    self::assertSame($color, $opt['color'], "$enumClass colorOptions color 不一致");
                    $matched = true;
                    break;
                }
            }
            self::assertTrue($matched, "$enumClass colorOptions() 缺少 case {$case->name}");
        }
    }

    /**
     * StatusEnum：启用/禁用
     */
    public function testStatusEnum(): void
    {
        $this->assertBasicEnum(StatusEnum::class);
        $this->assertColorEnum(StatusEnum::class);
        self::assertSame('启用', StatusEnum::ENABLED->desc());
        self::assertSame('禁用', StatusEnum::DISABLED->desc());
        self::assertSame(1, StatusEnum::ENABLED->value);
        self::assertSame(0, StatusEnum::DISABLED->value);
    }

    /**
     * YesNoEnum：是/否
     */
    public function testYesNoEnum(): void
    {
        $this->assertBasicEnum(YesNoEnum::class);
        $this->assertColorEnum(YesNoEnum::class);
        self::assertSame('是', YesNoEnum::YES->desc());
        self::assertSame('否', YesNoEnum::NO->desc());
    }

    /**
     * TerminalEnum：8 个终端的完整映射与选项结构
     */
    public function testTerminalEnum(): void
    {
        self::assertCount(8, TerminalEnum::cases());

        // label 中文名
        self::assertSame('平台端', TerminalEnum::ADMIN->label());
        self::assertSame('软件端', TerminalEnum::PC->label());
        self::assertSame('网页端', TerminalEnum::WEB->label());
        self::assertSame('微信小程序', TerminalEnum::WEAPP->label());
        self::assertSame('公众号', TerminalEnum::OFFICIAL->label());
        self::assertSame('H5', TerminalEnum::H5->label());
        self::assertSame('iOS', TerminalEnum::IOS->label());
        self::assertSame('Android', TerminalEnum::ANDROID->label());

        // dir：用户侧移动渠道落 wap，平台端 / 软件端 / 网页端各用自己的目录
        foreach ([TerminalEnum::WEAPP, TerminalEnum::OFFICIAL, TerminalEnum::H5, TerminalEnum::IOS, TerminalEnum::ANDROID] as $terminal) {
            self::assertSame('wap', $terminal->dir());
        }
        self::assertSame('admin', TerminalEnum::ADMIN->dir());
        self::assertSame('pc', TerminalEnum::PC->dir());
        self::assertSame('web', TerminalEnum::WEB->dir());

        // apiPrefix：用户侧终端为 api，平台端为 adminapi
        foreach (TerminalEnum::userValues() as $value) {
            self::assertSame('api', TerminalEnum::from($value)->apiPrefix());
        }
        self::assertSame('adminapi', TerminalEnum::ADMIN->apiPrefix());

        // loginEntity：用户侧为 user，平台端为 admin
        foreach (TerminalEnum::userValues() as $value) {
            self::assertSame('user', TerminalEnum::from($value)->loginEntity());
            self::assertFalse(TerminalEnum::from($value)->needLogin());
        }
        self::assertSame('admin', TerminalEnum::ADMIN->loginEntity());
        self::assertTrue(TerminalEnum::ADMIN->needLogin());

        // 终端值统一英文，不再兼容历史数字
        self::assertSame('admin', TerminalEnum::normalize('admin'));
        self::assertSame('weapp', TerminalEnum::normalize('weapp'));
        self::assertSame('h5', TerminalEnum::normalize('h5'));
        self::assertNull(TerminalEnum::normalize(4));
        self::assertNull(TerminalEnum::normalize(3));
        self::assertNull(TerminalEnum::normalize(99));

        // 用户侧终端不含平台后台
        self::assertSame(
            ['pc', 'web', 'weapp', 'official', 'h5', 'ios', 'android'],
            TerminalEnum::userValues()
        );

        // 配色按渠道区分，不再全部落在 primary/info
        self::assertSame('primary', TerminalEnum::ADMIN->color());
        self::assertSame('success', TerminalEnum::PC->color());
        self::assertSame('info', TerminalEnum::WEB->color());
        self::assertSame('success', TerminalEnum::WEAPP->color());
        self::assertSame('warning', TerminalEnum::OFFICIAL->color());
        self::assertSame('info', TerminalEnum::H5->color());
        self::assertSame('danger', TerminalEnum::IOS->color());
        self::assertSame('primary', TerminalEnum::ANDROID->color());
    }

    /**
     * AdminMenuTypeEnum：目录/菜单/按钮
     */
    public function testAdminMenuTypeEnum(): void
    {
        $this->assertBasicEnum(AdminMenuTypeEnum::class);
        $this->assertColorEnum(AdminMenuTypeEnum::class);
        self::assertSame('目录', AdminMenuTypeEnum::CATALOGUE->desc());
        self::assertSame('菜单', AdminMenuTypeEnum::MENU->desc());
        self::assertSame('按钮', AdminMenuTypeEnum::BUTTON->desc());
        self::assertSame('M', AdminMenuTypeEnum::CATALOGUE->value);
    }

    /**
     * AdminTokenStatusEnum：有效/过期 + fromAlive
     */
    public function testAdminTokenStatusEnum(): void
    {
        $this->assertBasicEnum(AdminTokenStatusEnum::class);
        $this->assertColorEnum(AdminTokenStatusEnum::class);
        self::assertSame(AdminTokenStatusEnum::VALID, AdminTokenStatusEnum::fromAlive(true));
        self::assertSame(AdminTokenStatusEnum::EXPIRED, AdminTokenStatusEnum::fromAlive(false));
    }

    /**
     * CmsArticleStatusEnum：文章状态 + isFrontVisible
     */
    public function testCmsArticleStatusEnum(): void
    {
        $this->assertBasicEnum(CmsArticleStatusEnum::class);
        $this->assertColorEnum(CmsArticleStatusEnum::class);
        self::assertTrue(CmsArticleStatusEnum::PUBLISHED->isFrontVisible());
        self::assertFalse(CmsArticleStatusEnum::HIDDEN->isFrontVisible());
        self::assertFalse(CmsArticleStatusEnum::DRAFT->isFrontVisible());
        self::assertFalse(CmsArticleStatusEnum::SCHEDULED->isFrontVisible());
    }

    /**
     * CmsAuditStatusEnum：评论审核状态
     */
    public function testCmsAuditStatusEnum(): void
    {
        $this->assertBasicEnum(CmsAuditStatusEnum::class);
        $this->assertColorEnum(CmsAuditStatusEnum::class);
        self::assertSame('待审核', CmsAuditStatusEnum::PENDING->desc());
        self::assertSame('已通过', CmsAuditStatusEnum::PASSED->desc());
        self::assertSame('已驳回', CmsAuditStatusEnum::REJECTED->desc());
    }

    /**
     * CmsCategoryTypeEnum：栏目类型 + isArticleChannel/hasOwnContent
     */
    public function testCmsCategoryTypeEnum(): void
    {
        $this->assertBasicEnum(CmsCategoryTypeEnum::class);
        $this->assertColorEnum(CmsCategoryTypeEnum::class);
        self::assertTrue(CmsCategoryTypeEnum::NORMAL->isArticleChannel());
        self::assertTrue(CmsCategoryTypeEnum::PRODUCT->isArticleChannel());
        self::assertTrue(CmsCategoryTypeEnum::SERVICE->isArticleChannel());
        self::assertTrue(CmsCategoryTypeEnum::ACTIVITY->isArticleChannel());
        self::assertTrue(CmsCategoryTypeEnum::CASE->isArticleChannel());
        self::assertFalse(CmsCategoryTypeEnum::SINGLE->isArticleChannel());
        self::assertFalse(CmsCategoryTypeEnum::EXTERNAL->isArticleChannel());
        self::assertFalse(CmsCategoryTypeEnum::AGREEMENT->isArticleChannel());

        self::assertTrue(CmsCategoryTypeEnum::SINGLE->hasOwnContent());
        self::assertTrue(CmsCategoryTypeEnum::AGREEMENT->hasOwnContent());
        self::assertFalse(CmsCategoryTypeEnum::NORMAL->hasOwnContent());
        self::assertFalse(CmsCategoryTypeEnum::EXTERNAL->hasOwnContent());
    }

    /**
     * CmsStatusEnum：显示/隐藏
     */
    public function testCmsStatusEnum(): void
    {
        $this->assertBasicEnum(CmsStatusEnum::class);
        $this->assertColorEnum(CmsStatusEnum::class);
        self::assertSame('显示', CmsStatusEnum::SHOW->desc());
        self::assertSame('隐藏', CmsStatusEnum::HIDDEN->desc());
    }

    /**
     * MailSceneEnum：邮件业务场景
     */
    public function testMailSceneEnum(): void
    {
        $this->assertBasicEnum(MailSceneEnum::class);
        self::assertSame('登录验证码', MailSceneEnum::LOGIN->desc());
        self::assertSame('绑定邮箱', MailSceneEnum::BIND_EMAIL->desc());
        self::assertSame('更换邮箱', MailSceneEnum::CHANGE_EMAIL->desc());
        self::assertSame('找回密码', MailSceneEnum::FIND_PASSWORD->desc());
        self::assertSame('测试发送', MailSceneEnum::TEST->desc());
        self::assertSame('YZMDL', MailSceneEnum::LOGIN->value);
    }

    /**
     * SysFileSourceEnum：文件来源
     */
    public function testSysFileSourceEnum(): void
    {
        $this->assertBasicEnum(SysFileSourceEnum::class);
        self::assertSame('后台', SysFileSourceEnum::ADMIN->desc());
        self::assertSame('用户', SysFileSourceEnum::USER->desc());
    }

    /**
     * SysFileTypeEnum：文件类型
     */
    public function testSysFileTypeEnum(): void
    {
        $this->assertBasicEnum(SysFileTypeEnum::class);
        self::assertSame('图片', SysFileTypeEnum::IMAGE->desc());
        self::assertSame('视频', SysFileTypeEnum::VIDEO->desc());
        self::assertSame('文件', SysFileTypeEnum::FILE->desc());
        self::assertSame(10, SysFileTypeEnum::IMAGE->value);
        self::assertSame(20, SysFileTypeEnum::VIDEO->value);
        self::assertSame(30, SysFileTypeEnum::FILE->value);
    }

    /**
     * SysMailDriverEnum：邮件通道 + known
     */
    public function testSysMailDriverEnum(): void
    {
        $this->assertBasicEnum(SysMailDriverEnum::class);
        self::assertTrue(SysMailDriverEnum::known('log'));
        self::assertTrue(SysMailDriverEnum::known('smtp'));
        self::assertFalse(SysMailDriverEnum::known('sendmail'));
        self::assertSame('调试通道（不真实投递，内容写日志）', SysMailDriverEnum::LOG->desc());
        self::assertSame('SMTP 服务器', SysMailDriverEnum::SMTP->desc());
    }

    /**
     * SysSmsDriverEnum：短信通道 + known
     */
    public function testSysSmsDriverEnum(): void
    {
        $this->assertBasicEnum(SysSmsDriverEnum::class);
        self::assertTrue(SysSmsDriverEnum::known('log'));
        self::assertTrue(SysSmsDriverEnum::known('aliyun'));
        self::assertTrue(SysSmsDriverEnum::known('tencent'));
        self::assertFalse(SysSmsDriverEnum::known('unknown'));
        self::assertSame('调试通道（不真实发送，验证码写日志）', SysSmsDriverEnum::LOG->desc());
        self::assertSame('阿里云短信', SysSmsDriverEnum::ALIYUN->desc());
        self::assertSame('腾讯云短信', SysSmsDriverEnum::TENCENT->desc());
    }

    /**
     * UserAddressIsDefaultEnum：默认地址
     */
    public function testUserAddressIsDefaultEnum(): void
    {
        $this->assertBasicEnum(UserAddressIsDefaultEnum::class);
        $this->assertColorEnum(UserAddressIsDefaultEnum::class);
        self::assertSame('默认地址', UserAddressIsDefaultEnum::YES->desc());
        self::assertSame('普通地址', UserAddressIsDefaultEnum::NO->desc());
    }

    /**
     * UserLoginSceneEnum：登录场景
     */
    public function testUserLoginSceneEnum(): void
    {
        $this->assertBasicEnum(UserLoginSceneEnum::class);
        self::assertSame('账号密码', UserLoginSceneEnum::ACCOUNT_PASSWORD->desc());
        self::assertSame('手机验证码', UserLoginSceneEnum::MOBILE_CAPTCHA->desc());
        self::assertSame('第三方登录', UserLoginSceneEnum::THIRD_LOGIN->desc());
    }

    /**
     * UserNationEnum：56 个民族 + nameOptions
     */
    public function testUserNationEnum(): void
    {
        $this->assertBasicEnum(UserNationEnum::class);
        self::assertCount(56, UserNationEnum::cases());

        // nameOptions 的 value/label 与 case 一致（value 即族名）
        $options = UserNationEnum::nameOptions();
        self::assertCount(56, $options);
        self::assertSame('汉族', UserNationEnum::HA->desc());
        self::assertSame('汉族', UserNationEnum::HA->value);
        foreach ($options as $opt) {
            self::assertSame($opt['value'], $opt['label'], '民族 nameOptions 的 value/label 应一致');
        }
    }

    /**
     * UserTokenStatusEnum：令牌状态 + fromAlive
     */
    public function testUserTokenStatusEnum(): void
    {
        $this->assertBasicEnum(UserTokenStatusEnum::class);
        $this->assertColorEnum(UserTokenStatusEnum::class);
        self::assertSame(UserTokenStatusEnum::VALID, UserTokenStatusEnum::fromAlive(true));
        self::assertSame(UserTokenStatusEnum::EXPIRED, UserTokenStatusEnum::fromAlive(false));
    }


}
