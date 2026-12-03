//菜单主题类型
export enum ThemeEnum {
    LIGHT = 'light',
    DARK = 'dark'
}

// 菜单类型
export enum MenuEnum {
    CATALOGUE = 'M',
    MENU = 'C',
    BUTTON = 'A'
}

// 屏幕
export enum ScreenEnum {
    SM = 640,
    MD = 768,
    LG = 1024,
    XL = 1280,
    '2XL' = 1536
}

// 内容栏目类型（cms_category.type）
export enum CmsCategoryTypeEnum {
    NORMAL = 'normal',
    SINGLE = 'single',
    EXTERNAL = 'external',
    PRODUCT = 'product',
    SERVICE = 'service',
    ACTIVITY = 'activity',
    CASE = 'case',
    AGREEMENT = 'agreement'
}

// 内容评论审核状态（cms_comment.audit_status）
export enum CmsAuditStatusEnum {
    PENDING = 0,
    PASSED = 1,
    REJECTED = 2
}

