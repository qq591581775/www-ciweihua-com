<?php

declare(strict_types=1);

namespace app\common\validate\sys;

use app\BaseValidate;

/**
 * 系统配置验证（对应 sys_config 表，按设置分组分场景）
 */
class SysConfigValidate extends BaseValidate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        // 系统设置（site / admin / web / wap / file 五组）：后台按选项卡分卡提交，
        // 每卡只带自己的键，这里只校验格式与取值范围，必填交给前端当页校验
        'name'                     => 'max:30',
        'title'                    => 'max:30',
        'url'                      => 'max:255',
        'version'                  => 'max:30',
        'site_open'                => 'in:0,1',
        'unique_identification'    => 'max:100',
        'web_title'                => 'max:30',
        'web_name'                 => 'max:30',
        'wap_name'                 => 'max:30',
        'admin_title'              => 'max:30',
        // 上传大小限制（单位 MB，0 表示不限制，上限 1024 MB）
        'file_image_size'          => 'integer|between:0,1024',
        'file_video_size'          => 'integer|between:0,1024',
        'file_file_size'           => 'integer|between:0,1024',
        // 缩略图（file 组）
        'thumb_open'               => 'in:0,1',
        'thumb_width'              => 'integer|between:10,4096',
        'thumb_height'             => 'integer|between:10,4096',
        'thumb_crop'               => 'in:0,1',
        // 水印（file 组）
        'watermark_open'           => 'in:0,1',
        'watermark_type'           => 'in:text,image',
        'watermark_content'        => 'max:255',
        'watermark_position'       => 'in:top_left,top_center,top_right,middle_left,middle_center,middle_right,bottom_left,bottom_center,bottom_right',
        'watermark_opacity'        => 'integer|between:0,100',
        // 存储方式（同步 storage.default）
        'storage_default'          => 'in:local,aliyun,qcloud,qiniu,s3',
        // 备案配置（beian 组）
        'beian_icp'                => 'max:100',
        'beian_police'             => 'max:100',
        'beian_icp_link'           => 'max:255',
        'beian_copyright'          => 'max:255',
        // 用户配置（user 场景）：只允许 0/1 开关、整数积分、普通图片路径
        'user_avatar'              => 'max:255',
        'coerce_mobile'            => 'in:0,1',
        'gift_score'               => 'integer|egt:0',
    ];

    /**
     * 错误消息
     *
     * @var array
     */
    protected $message = [
        'name.max'                 => '网站名称最长为30个字符',
        'title.max'                => '站点标题最长为30个字符',
        'url.max'                  => '站点地址最长255个字符',
        'version.max'              => '系统版本号最长为30个字符',
        'site_open.in'             => '站点开关值错误',
        'unique_identification.max' => '唯一标识最长为100个字符',
        'web_title.max'            => '网页端标题最长为30个字符',
        'web_name.max'             => '网站名称最长为30个字符',
        'wap_name.max'             => '手机端名称最长为30个字符',
        'admin_title.max'          => '后台标题最长为30个字符',
        'file_image_size.integer'  => '图片上传大小限制必须为整数',
        'file_image_size.between'  => '图片上传大小限制必须在0-1024MB之间',
        'file_video_size.integer'  => '视频上传大小限制必须为整数',
        'file_video_size.between'  => '视频上传大小限制必须在0-1024MB之间',
        'file_file_size.integer'   => '文件上传大小限制必须为整数',
        'file_file_size.between'   => '文件上传大小限制必须在0-1024MB之间',
        'thumb_open.in'            => '缩略图开关值错误',
        'thumb_width.integer'      => '缩略图宽度必须为整数',
        'thumb_width.between'      => '缩略图宽度必须在10-4096之间',
        'thumb_height.integer'     => '缩略图高度必须为整数',
        'thumb_height.between'     => '缩略图高度必须在10-4096之间',
        'thumb_crop.in'            => '缩略图裁剪值错误',
        'watermark_open.in'        => '水印开关值错误',
        'watermark_type.in'        => '水印类型值错误',
        'watermark_content.max'    => '水印内容最长为255个字符',
        'watermark_position.in'    => '水印位置值错误',
        'watermark_opacity.integer' => '水印透明度必须为整数',
        'watermark_opacity.between' => '水印透明度必须在0-100之间',
        'storage_default.in'       => '存储方式值错误',
        'beian_icp.max'            => 'ICP备案号最长为100个字符',
        'beian_police.max'         => '公安备案号最长为100个字符',
        'beian_icp_link.max'       => '备案链接最长255个字符',
        'beian_copyright.max'      => '版权信息最长为255个字符',
        'user_avatar.max'          => '默认头像路径最长255个字符',
        'coerce_mobile.in'         => '强制绑定手机号只能是开启或关闭',
        'gift_score.integer'       => '注册赠送积分必须为整数',
        'gift_score.egt'           => '注册赠送积分不能小于0',
    ];

    /**
     * 用户配置场景
     *
     * @return self
     */
    public function sceneUser(): self
    {
        return $this->only(['user_avatar', 'coerce_mobile']);
    }

    /**
     * 系统设置场景（site / admin / web / wap / file 五组）
     *
     * @return self
     */
    public function sceneWebsite(): self
    {
        return $this->only([
            'name',
            'title',
            'url',
            'version',
            'site_open',
            'unique_identification',
            'admin_title',
            'web_title',
            'web_name',
            'wap_name',
            'file_image_size',
            'file_video_size',
            'file_file_size',
            'thumb_open',
            'thumb_width',
            'thumb_height',
            'thumb_crop',
            'watermark_open',
            'watermark_type',
            'watermark_content',
            'watermark_position',
            'watermark_opacity',
            'storage_default',
            'beian_icp',
            'beian_police',
            'beian_icp_link',
            'beian_copyright',
        ]);
    }
}
