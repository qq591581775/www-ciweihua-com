<?php

// 移动端（H5 / 小程序 / APP）直接写死的界面约定。
// 这里只放公共默认值，页面实际渲染仍由 view/uniapp 自己完成，不再有后台装修数据。
return [
    // 底部导航固定两项；图标走安装包内的 static，不依赖远程素材。
    'tabbar'    => [
        [
            'name'        => '首页',
            'selected'    => '/static/images/tabbar/home_s.png',
            'unselected'  => '/static/images/tabbar/home.png',
            'link'        => [
                'path'   => '/pages/theme/index/index',
                'name'   => '首页',
                'type'   => 'custom',
                'canTab' => true,
            ],
            'is_show'     => 1,
        ],
        [
            'name'        => '我的',
            'selected'    => '/static/images/tabbar/user_s.png',
            'unselected'  => '/static/images/tabbar/user.png',
            'link'        => [
                'path'   => '/pages/user/index',
                'name'   => '我的',
                'type'   => 'custom',
                'canTab' => true,
            ],
            'is_show'     => 1,
        ],
    ],
    // 移动端内置配色。
    'tabbar_style' => [
        'default_color'  => '#999999',
        'selected_color' => '#4153ff',
    ],
];
