const config = {
    terminal: 'admin', //终端：与后端 TerminalEnum 的 value 对齐（字符串，不再是旧版的数字 1）
    title: '动说管理系统', //网站默认标题
    version: '0.4.6', //版本号，与 git 标签同步
    baseUrl: `${import.meta.env.VITE_APP_BASE_URL || ''}/`, //请求接口域名
    urlPrefix: 'adminapi', //请求默认前缀
    timeout: 10 * 1000 //请求超时时长
}

export default config
