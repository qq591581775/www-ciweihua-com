<?php

// 多应用模式下本文件不会被加载：Http::loadRoutes() 在 MultiApp 之后执行，
// 只读它设定的那个路由目录（app/<应用>/route/）。
// 站点入口与各端深链接兜底在 app/index/route/app.php，
// 接口未匹配 URL 由框架默认调度解析，认证链在 app/<应用>/config/route.php。