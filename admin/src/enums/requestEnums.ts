export enum ContentTypeEnum {
    // json
    JSON = 'application/json;charset=UTF-8',
    // form-data   上传资源（图片，视频）
    FORM_DATA = 'multipart/form-data;charset=UTF-8'
}

export enum RequestMethodsEnum {
    GET = 'GET',
    POST = 'POST'
}

export enum RequestCodeEnum {
    // 需要登录
    LOGIN_FAILURE = -1,
    // 请求成功
    SUCCESS = 0,
    // 请求失败
    ERROR = 1,
    // 需要打开新页面
    OPEN_NEW_PAGE = 2
}
