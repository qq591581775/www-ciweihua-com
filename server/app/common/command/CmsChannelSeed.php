<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\enum\cms\CmsArticleStatusEnum;
use app\common\enum\cms\CmsCategoryTypeEnum;
use app\common\enum\cms\CmsStatusEnum;
use app\common\service\cms\SeoSnapshotService;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

/**
 * 把官网原有静态产品 / 服务 / 案例 / 活动 / 资讯内容迁入 CMS。
 *
 * 设计目标：
 * 1. 只建一套栏目：产品、服务、活动、案例各自一个顶级栏目，下面按原有分类建子栏目；
 * 2. 以「栏目 + 标题」做幂等键，重复执行不会产生重复文章；
 * 3. 文章正文使用后台编辑器可继续维护的 HTML，迁完即可在文章管理里改。
 *
 * 用法：
 *     php think cms:channel-seed
 */
class CmsChannelSeed extends Command
{
    /**
     * 栏目定义：type => [顶级栏目名, 子栏目列表]
     */
    private const CHANNELS = [
        CmsCategoryTypeEnum::PRODUCT->value => [
            'name'     => '产品中心',
            'desc'     => '面向软件外包与企业数字化的产品与解决方案',
            'children' => ['协同办公', '企业管理', '项目管理', '客户关系', '行业定制'],
        ],
        CmsCategoryTypeEnum::SERVICE->value => [
            'name'     => '服务方案',
            'desc'     => '软件定制开发与全链路交付服务',
            'children' => ['数字化咨询', '网站开发', '移动应用', '企业系统', 'API 与后端', '数据与智能', '云与运维', '质量保障'],
        ],
        CmsCategoryTypeEnum::ACTIVITY->value => [
            'name'     => '活动中心',
            'desc'     => '产品发布、技术沙龙与客户交流活动',
            'children' => ['产品发布', '技术沙龙', '客户活动', '技术培训'],
        ],
        CmsCategoryTypeEnum::CASE->value => [
            'name'     => '客户案例',
            'desc'     => '真实项目交付与业务结果',
            'children' => ['企业平台', '移动应用', '数据平台', '电商平台'],
        ],
    ];

    /**
     * 历史文章标题对应的短 slug，先迁移已有内容再补新内容
     */
    private const LEGACY_SLUGS = [
        '某大型金融机构客户服务平台' => 'finapp',
        '连锁零售门店管理系统' => 'retailapp',
        '医疗健康 App' => 'medapp',
        '在线教育学习平台' => 'education',
        '物流数据可视化平台' => 'logistics',
        '电商平台推荐系统' => 'recommend',
        '品牌电商小程序' => 'brandmini',
        '跨境电商独立站' => 'crossshop',
        '企业数字化转型趋势研讨会' => 'trend',
        '智能协同办公系统 2.0 发布' => 'collab2',
        '企业数字化转型技术沙龙' => 'salon',
        '某大型制造企业数字化升级项目启动' => 'manufacture',
        '客户关系管理系统上线' => 'crmlaunch',
        '企业软件开发技术分享会' => 'devshare',
    ];

    /**
     * 文章定义：type => 列表
     */
    private const ARTICLES = [
        CmsCategoryTypeEnum::PRODUCT->value => [
            [
                'title'       => '企业协同办公平台',
                'slug'        => 'collab',
                'category'    => '协同办公',
                'description' => '面向中大型企业的统一协作入口，把组织通讯、审批、文档、日程和会议放进一个工作台，减少多系统来回切换。',
                'features'    => ['组织通讯录', '即时消息', '审批流程', '文档协同', '日程与会议', '多端同步'],
                'hot'         => true,
            ],
            [
                'title'       => '智能 OA 办公系统',
                'slug'        => 'oa',
                'category'    => '协同办公',
                'description' => '把请假、报销、用印、采购等日常流程搬到线上，用低代码表单快速适配企业制度，移动端随时处理待办。',
                'features'    => ['低代码表单', '流程引擎', '移动审批', '消息待办', '权限分级'],
                'hot'         => true,
            ],
            [
                'title'       => '企业知识库',
                'slug'        => 'wiki',
                'category'    => '协同办公',
                'description' => '沉淀项目文档、技术方案和制度规范，支持全文检索、版本追溯与权限水印，让经验不再散落在个人电脑里。',
                'features'    => ['全文检索', '文档版本', '标签体系', '权限水印', '多端同步'],
                'hot'         => false,
            ],
            [
                'title'       => '项目交付管理平台',
                'slug'        => 'delivery',
                'category'    => '项目管理',
                'description' => '面向软件外包交付场景，从需求池、迭代排期到客户验收全流程在线，项目进度和风险一屏可见。',
                'features'    => ['需求池', '迭代看板', '工时统计', '里程碑', '客户验收', '风险预警'],
                'hot'         => true,
            ],
            [
                'title'       => '研发任务与缺陷跟踪',
                'slug'        => 'tracker',
                'category'    => '项目管理',
                'description' => '把任务拆分、缺陷流转和版本发布串起来，研发、测试与项目经理共用一套进度口径。',
                'features'    => ['任务拆分', '缺陷流转', '代码关联', '燃尽图', '版本报表'],
                'hot'         => false,
            ],
            [
                'title'       => '企业 ERP 套件',
                'slug'        => 'erp',
                'category'    => '企业管理',
                'description' => '覆盖财务、采购、库存和生产的轻量 ERP，先跑通主流程，再按企业规模逐步扩展，不一次性堆满功能。',
                'features'    => ['财务核算', '采购管理', '库存管理', '生产工单', '经营报表'],
                'hot'         => true,
            ],
            [
                'title'       => '人力资源管理系统',
                'slug'        => 'hr',
                'category'    => '企业管理',
                'description' => '从招聘、入转调离到考勤、薪酬和绩效，员工全生命周期数据在一个系统里闭环。',
                'features'    => ['招聘管理', '员工档案', '考勤排班', '薪酬核算', '绩效考核'],
                'hot'         => true,
            ],
            [
                'title'       => '合同与印章管理',
                'slug'        => 'contract',
                'category'    => '企业管理',
                'description' => '合同起草、审批、签署、归档和到期提醒全流程管理，印章使用留痕，降低跨部门协作风险。',
                'features'    => ['合同模板', '审批流', '电子签', '印章台账', '到期提醒'],
                'hot'         => false,
            ],
            [
                'title'       => '费控与报销平台',
                'slug'        => 'expense',
                'category'    => '企业管理',
                'description' => '把预算、差旅、发票和报销审批连成一条线，发票 OCR 自动识别，财务对账更省时间。',
                'features'    => ['预算控制', '发票 OCR', '差旅申请', '报销审批', '财务对账'],
                'hot'         => false,
            ],
            [
                'title'       => '资产与设备管理',
                'slug'        => 'asset',
                'category'    => '企业管理',
                'description' => '固定资产、办公设备和生产设备统一建账，领用、盘点、维保和折旧都有记录。',
                'features'    => ['资产台账', '领用归还', '扫码盘点', '维保计划', '折旧统计'],
                'hot'         => false,
            ],
            [
                'title'       => '采购与供应商协同',
                'slug'        => 'procure',
                'category'    => '企业管理',
                'description' => '询价比价、供应商准入、订单协同和对账结算在线完成，采购过程可追踪、可复盘。',
                'features'    => ['询价比价', '供应商准入', '订单协同', '到货验收', '对账结算'],
                'hot'         => false,
            ],
            [
                'title'       => '仓储与库存管理',
                'slug'        => 'wms',
                'category'    => '企业管理',
                'description' => '支持多仓、多货主、批次和条码管理，库存预警与盘点任务自动生成，减少压货和缺货。',
                'features'    => ['多仓管理', '批次追踪', '条码作业', '库存预警', '盘点任务'],
                'hot'         => false,
            ],
            [
                'title'       => '客户关系管理 CRM',
                'slug'        => 'crm',
                'category'    => '客户关系',
                'description' => '从线索、商机、跟进到报价和回款，销售过程全部留痕，管理者能看到每个客户的真实进展。',
                'features'    => ['线索管理', '商机漏斗', '跟进记录', '报价管理', '回款跟踪'],
                'hot'         => true,
            ],
            [
                'title'       => '销售与渠道管理',
                'slug'        => 'channel',
                'category'    => '客户关系',
                'description' => '面向代理商和经销商的渠道协同平台，支持分级管理、返利政策、订单与库存共享。',
                'features'    => ['渠道分级', '返利政策', '订单协同', '库存共享', '渠道看板'],
                'hot'         => false,
            ],
            [
                'title'       => '客服工单与呼叫中心',
                'slug'        => 'support',
                'category'    => '客户关系',
                'description' => '把电话、在线客服、邮件和表单汇成统一工单池，按 SLA 自动分派、升级和质检。',
                'features'    => ['多渠道接入', '工单流转', 'SLA 管理', '知识库', '服务质检'],
                'hot'         => false,
            ],
            [
                'title'       => '零售门店数字化',
                'slug'        => 'retail',
                'category'    => '行业定制',
                'description' => '面向连锁零售的门店经营系统，收银、会员、库存、促销和门店报表打通，总部能看到实时经营情况。',
                'features'    => ['收银结算', '会员营销', '门店库存', '促销活动', '经营看板'],
                'hot'         => true,
            ],
            [
                'title'       => '教育培训管理平台',
                'slug'        => 'edu',
                'category'    => '行业定制',
                'description' => '覆盖招生、排课、教务、在线学习和家校沟通，适配培训机构与职业教育的日常运营。',
                'features'    => ['招生线索', '课程排期', '教务管理', '在线学习', '家校沟通'],
                'hot'         => false,
            ],
            [
                'title'       => '医疗健康服务系统',
                'slug'        => 'medical',
                'category'    => '行业定制',
                'description' => '面向医院和健康服务机构的预约、随访与患者服务系统，兼顾数据权限和合规要求。',
                'features'    => ['预约挂号', '电子病历', '随访计划', '在线支付', '数据合规'],
                'hot'         => false,
            ],
            [
                'title'       => '制造业 MES 系统',
                'slug'        => 'mes',
                'category'    => '行业定制',
                'description' => '从生产工单、报工、质量和设备管理切入，帮制造企业把车间现场数据实时汇总到管理层。',
                'features'    => ['生产工单', '扫码报工', '质量追溯', '设备点检', '车间看板'],
                'hot'         => true,
            ],
            [
                'title'       => '物流运输管理 TMS',
                'slug'        => 'tms',
                'category'    => '行业定制',
                'description' => '覆盖订单调度、路径规划、在途跟踪、回单管理和运费结算，适合第三方物流与车队企业。',
                'features'    => ['订单调度', '路径规划', '在途跟踪', '回单管理', '运费结算'],
                'hot'         => false,
            ],
            [
                'title'       => '金融业务中台',
                'slug'        => 'finance',
                'category'    => '行业定制',
                'description' => '为金融和类金融业务搭建客户、产品、风控和审批中台，支持多产品并行与统一权限。',
                'features'    => ['客户中心', '产品配置', '风控规则', '审批流', '监管报表'],
                'hot'         => false,
            ],
            [
                'title'       => '物业与园区管理',
                'slug'        => 'property',
                'category'    => '行业定制',
                'description' => '物业收费、报修、门禁、巡检和公告集中管理，适合园区、写字楼和住宅物业。',
                'features'    => ['收费管理', '在线报修', '门禁管理', '巡检计划', '公告通知'],
                'hot'         => false,
            ],
            [
                'title'       => '餐饮连锁管理',
                'slug'        => 'catering',
                'category'    => '行业定制',
                'description' => '从点餐、收银到供应链和会员运营，帮助连锁餐饮把门店数据统一起来。',
                'features'    => ['扫码点餐', '收银结算', '中央厨房', '会员运营', '门店报表'],
                'hot'         => false,
            ],
            [
                'title'       => '建筑工程项目管理',
                'slug'        => 'engineering',
                'category'    => '行业定制',
                'description' => '围绕进度、成本、劳务、材料和安全巡检管理建筑项目，现场数据及时回传公司。',
                'features'    => ['进度计划', '成本控制', '劳务实名', '材料管理', '安全巡检'],
                'hot'         => false,
            ],
        ],
        CmsCategoryTypeEnum::SERVICE->value => [
            [
                'title'       => '网站开发',
                'slug'        => 'web',
                'category'    => '网站开发',
                'description' => '面向企业官网、品牌站点和营销活动的响应式网站开发，从信息架构、视觉实现到上线后的内容维护。',
                'features'    => ['信息架构', '响应式设计', 'SEO 基础', '内容后台', '性能优化'],
                'hot'         => true,
            ],
            [
                'title'       => '移动应用开发',
                'slug'        => 'mobile',
                'category'    => '移动应用',
                'description' => 'iOS、Android 原生应用及 Flutter / React Native 跨平台应用开发，覆盖设计、开发、上架与持续迭代。',
                'features'    => ['iOS / Android', '跨平台方案', '应用上架', '推送与统计', '持续迭代'],
                'hot'         => true,
            ],
            [
                'title'       => '企业系统定制',
                'slug'        => 'system',
                'category'    => '企业系统',
                'description' => '面向企业经营管理场景的定制系统开发，把审批、业务流转、报表和权限按实际流程落地。',
                'features'    => ['流程梳理', '权限体系', '业务表单', '报表看板', '系统集成'],
                'hot'         => true,
            ],
            [
                'title'       => 'API 与后端服务',
                'slug'        => 'api',
                'category'    => 'API 与后端',
                'description' => 'RESTful API、微服务与后端架构设计，支持多端接入、第三方对接和高并发场景的性能优化。',
                'features'    => ['接口设计', '微服务', '鉴权与限流', '性能优化', '接口文档'],
                'hot'         => false,
            ],
            [
                'title'       => '数字化咨询服务',
                'slug'        => 'consult',
                'category'    => '数字化咨询',
                'description' => '从业务目标出发梳理现状、流程和系统边界，输出可执行的数字化路线，而不是先选一套软件。',
                'features'    => ['现状诊断', '流程梳理', '系统盘点', '路线图', '投入估算'],
                'hot'         => true,
            ],
            [
                'title'       => '数字化规划与咨询',
                'slug'        => 'strategy',
                'category'    => '数字化咨询',
                'description' => '面向企业中长期数字化建设，做系统盘点、优先级排序和投入节奏规划，让每一期投入都能验收。',
                'features'    => ['目标对齐', '优先级排序', '架构规划', '实施路径', '验收标准'],
                'hot'         => false,
            ],
            [
                'title'       => '企业门户开发',
                'slug'        => 'portal',
                'category'    => '网站开发',
                'description' => '企业门户、客户门户和供应商门户开发，把多套系统的入口、待办和关键数据收拢到一个工作台。',
                'features'    => ['统一入口', '待办聚合', '单点登录', '角色门户', '移动适配'],
                'hot'         => false,
            ],
            [
                'title'       => '电商平台开发',
                'slug'        => 'store',
                'category'    => '网站开发',
                'description' => 'B2B、B2C 电商平台开发，覆盖商品、订单、支付、营销和售后，支持与 ERP、仓储系统对接。',
                'features'    => ['商品管理', '订单支付', '营销工具', '售后流程', 'ERP 对接'],
                'hot'         => false,
            ],
            [
                'title'       => '微信小程序开发',
                'slug'        => 'mini',
                'category'    => '移动应用',
                'description' => '微信小程序、企业微信应用开发，覆盖预约、商城、会员、表单和内部工具等轻量业务场景。',
                'features'    => ['微信生态', '预约 / 商城', '会员体系', '表单工具', '审核上架'],
                'hot'         => true,
            ],
            [
                'title'       => '跨平台 APP 开发',
                'slug'        => 'app',
                'category'    => '移动应用',
                'description' => '一套业务逻辑同时交付 iOS、Android 和 H5，降低多端维护成本，适合快速验证和持续迭代。',
                'features'    => ['跨平台开发', '原生能力', '多端发布', '热更新', '数据统计'],
                'hot'         => false,
            ],
            [
                'title'       => '客户关系系统定制',
                'slug'        => 'sales',
                'category'    => '企业系统',
                'description' => '围绕线索、商机、报价、合同和回款定制客户关系系统，让销售过程和业绩预测有统一口径。',
                'features'    => ['线索管理', '商机跟进', '报价合同', '回款预测', '销售报表'],
                'hot'         => false,
            ],
            [
                'title'       => '人力资源系统定制',
                'slug'        => 'people',
                'category'    => '企业系统',
                'description' => '从招聘、入转调离到考勤、薪酬和绩效，按企业制度定制人力资源系统，减少 Excel 串联。',
                'features'    => ['招聘入职', '考勤薪酬', '绩效考核', '员工自助', '组织权限'],
                'hot'         => false,
            ],
            [
                'title'       => '项目管理系统定制',
                'slug'        => 'pms',
                'category'    => '企业系统',
                'description' => '面向软件交付和工程项目，管理需求、任务、排期、工时、验收和风险，项目进度一屏可见。',
                'features'    => ['需求池', '迭代排期', '工时管理', '客户验收', '风险预警'],
                'hot'         => true,
            ],
            [
                'title'       => '系统集成服务',
                'slug'        => 'integration',
                'category'    => 'API 与后端',
                'description' => '打通 ERP、CRM、OA、财务和第三方平台，做接口、数据同步与主数据治理，减少重复录入。',
                'features'    => ['接口对接', '数据同步', '主数据', '单点登录', '异常监控'],
                'hot'         => false,
            ],
            [
                'title'       => '数据平台建设',
                'slug'        => 'data',
                'category'    => '数据与智能',
                'description' => '搭建企业数据仓库和数据中台，完成多源采集、清洗、指标口径统一和权限管理。',
                'features'    => ['数据采集', '清洗建模', '指标口径', '数据权限', '调度监控'],
                'hot'         => false,
            ],
            [
                'title'       => '数据可视化与大屏',
                'slug'        => 'bi',
                'category'    => '数据与智能',
                'description' => '经营看板、管理驾驶舱和大屏可视化开发，把关键指标按角色分层呈现，支持移动端查看。',
                'features'    => ['指标体系', '管理看板', '大屏设计', '移动查看', '权限分层'],
                'hot'         => true,
            ],
            [
                'title'       => 'AI 应用落地',
                'slug'        => 'ai',
                'category'    => '数据与智能',
                'description' => '把大模型能力接入现有业务，做知识库问答、文档处理、客服辅助和流程自动化，先小场景验证。',
                'features'    => ['知识库问答', '文档处理', '客服辅助', '流程自动化', '效果评估'],
                'hot'         => true,
            ],
            [
                'title'       => '云部署与运维',
                'slug'        => 'cloud',
                'category'    => '云与运维',
                'description' => '云服务器、容器、数据库和发布流程的部署与运维，支持私有化、混合云和持续集成。',
                'features'    => ['云部署', '容器化', '数据库运维', 'CI/CD', '监控告警'],
                'hot'         => false,
            ],
            [
                'title'       => '安全加固与等保',
                'slug'        => 'security',
                'category'    => '云与运维',
                'description' => '面向等保和业务安全做漏洞排查、权限加固、日志审计和数据备份，给出可执行的整改清单。',
                'features'    => ['漏洞排查', '权限加固', '日志审计', '备份恢复', '等保整改'],
                'hot'         => false,
            ],
            [
                'title'       => '测试与质量保障',
                'slug'        => 'qa',
                'category'    => '质量保障',
                'description' => '功能测试、接口测试、性能测试和上线验收，建立可重复的测试流程和质量基线。',
                'features'    => ['功能测试', '接口测试', '性能测试', '回归流程', '上线验收'],
                'hot'         => false,
            ],
        ],
        CmsCategoryTypeEnum::CASE->value => [
            [
                'title'       => '某大型金融机构客户服务平台',
                'category'    => '企业平台',
                'description' => '为头部金融机构打造统一客户服务平台，整合多渠道客服能力，实现智能分诊和工单流转。',
                'features'    => ['客服响应时间缩短 60%', '客户满意度提升 35%', '年节省人力成本 200 万'],
                'hot'         => true,
            ],
            [
                'title'       => '连锁零售门店管理系统',
                'category'    => '企业平台',
                'description' => '为连锁零售品牌开发门店管理 SaaS 平台，支持库存管理、销售分析、员工排班等核心功能。',
                'features'    => ['覆盖 500+ 门店', '库存周转率提升 40%', '数据实时同步'],
                'hot'         => false,
            ],
            [
                'title'       => '医疗健康 App',
                'category'    => '移动应用',
                'description' => '开发面向患者的移动端应用，支持在线问诊、药品配送、健康档案管理等功能。',
                'features'    => ['日活用户 10 万+', 'App 评分 4.8', '支持 50+ 医院接入'],
                'hot'         => true,
            ],
            [
                'title'       => '在线教育学习平台',
                'category'    => '移动应用',
                'description' => '为教育机构打造在线学习平台，支持直播授课、作业批改、学习进度跟踪等功能。',
                'features'    => ['课程完成率提升 50%', '支持万人同时在线', '多端适配'],
                'hot'         => false,
            ],
            [
                'title'       => '物流数据可视化平台',
                'category'    => '数据平台',
                'description' => '为物流企业提供实时数据可视化大屏，监控车辆位置、运输状态、配送效率等核心指标。',
                'features'    => ['实时追踪 1000+ 车辆', '异常预警准确率 95%', '决策效率提升 3 倍'],
                'hot'         => false,
            ],
            [
                'title'       => '电商平台推荐系统',
                'category'    => '数据平台',
                'description' => '基于用户行为数据构建个性化推荐引擎，提升商品曝光率和转化率。',
                'features'    => ['点击率提升 25%', '转化率提升 18%', 'GMV 增长 30%'],
                'hot'         => true,
            ],
            [
                'title'       => '品牌电商小程序',
                'category'    => '电商平台',
                'description' => '为知名服装品牌开发微信小程序商城，支持商品展示、在线下单、会员管理等完整电商功能。',
                'features'    => ['首月 GMV 突破 100 万', '复购率 35%', '用户留存率 60%'],
                'hot'         => true,
            ],
            [
                'title'       => '跨境电商独立站',
                'category'    => '电商平台',
                'description' => '为出口型企业搭建多语言跨境电商网站，支持多币种支付和国际物流追踪。',
                'features'    => ['覆盖 20+ 国家市场', '支付成功率 98%', '月订单量 5000+'],
                'hot'         => false,
            ],
            [
                'title'       => '制造执行协同平台',
                'slug'        => 'manufacturing',
                'category'    => '企业平台',
                'description' => '为装备制造企业搭建生产执行与协同平台，打通计划、工单、质检和设备数据，减少现场信息断点。',
                'features'    => ['工单流转效率提升 45%', '生产异常响应缩短 50%', '质检数据全程可追溯'],
                'hot'         => true,
            ],
            [
                'title'       => '商业地产租赁管理平台',
                'slug'        => 'lease',
                'category'    => '企业平台',
                'description' => '为商业地产运营商开发租赁管理平台，覆盖房源、合同、账单、维修和租户服务。',
                'features'    => ['合同审批周期缩短 60%', '账单差错率降至 1% 以下', '租户在线服务使用率 80%'],
                'hot'         => false,
            ],
            [
                'title'       => '连锁酒店会员运营平台',
                'slug'        => 'hotel',
                'category'    => '企业平台',
                'description' => '为连锁酒店集团搭建会员与营销平台，统一积分、券包、门店权益和会员画像。',
                'features'    => ['会员复购率提升 28%', '营销活动上线效率提升 3 倍', '覆盖 120+ 门店'],
                'hot'         => true,
            ],
            [
                'title'       => '校园服务小程序',
                'slug'        => 'campus',
                'category'    => '移动应用',
                'description' => '为高校开发校园服务小程序，整合课表、报修、场馆预约、失物招领和校园通知。',
                'features'    => ['覆盖 3 万+ 师生', '报修平均响应 2 小时', '高频服务线上化率 90%'],
                'hot'         => false,
            ],
            [
                'title'       => '现场巡检移动应用',
                'slug'        => 'field',
                'category'    => '移动应用',
                'description' => '为能源与工程企业开发离线可用的巡检应用，支持扫码打卡、隐患上报、照片留证和轨迹回传。',
                'features'    => ['巡检完成率提升 35%', '隐患闭环时间缩短 50%', '弱网环境稳定可用'],
                'hot'         => true,
            ],
            [
                'title'       => '保险理赔移动端',
                'slug'        => 'insurance',
                'category'    => '移动应用',
                'description' => '为保险公司开发理赔移动端，支持资料上传、进度查询、视频查勘和理赔沟通。',
                'features'    => ['理赔材料一次通过率 85%', '平均结案时间缩短 40%', '客户满意度提升 22%'],
                'hot'         => false,
            ],
            [
                'title'       => '医院运营数据平台',
                'slug'        => 'hospital',
                'category'    => '数据平台',
                'description' => '为医院搭建运营数据中心，统一门诊、住院、药耗和财务口径，支撑科室运营分析。',
                'features'    => ['报表制作时间缩短 70%', '药耗异常识别率提升 3 倍', '运营指标口径统一'],
                'hot'         => false,
            ],
            [
                'title'       => '银行风控决策平台',
                'slug'        => 'bankrisk',
                'category'    => '数据平台',
                'description' => '为银行零售业务搭建风控决策平台，整合规则、模型、名单和人工复核流程。',
                'features'    => ['审批自动化率 80%', '风险拦截准确率 92%', '策略迭代周期缩短 50%'],
                'hot'         => true,
            ],
            [
                'title'       => '网络货运调度平台',
                'slug'        => 'transport',
                'category'    => '数据平台',
                'description' => '为网络货运企业开发调度与结算平台，覆盖运单、车辆、司机、轨迹和费用对账。',
                'features'    => ['车辆空驶率降低 18%', '对账周期缩短 60%', '运输异常实时预警'],
                'hot'         => false,
            ],
            [
                'title'       => '生鲜供应链平台',
                'slug'        => 'fresh',
                'category'    => '电商平台',
                'description' => '为生鲜零售企业搭建供应链与履约平台，打通采购、分拣、库存、门店和即时配送。',
                'features'    => ['损耗率降低 25%', '履约准时率提升至 96%', '门店补货效率提升 40%'],
                'hot'         => true,
            ],
            [
                'title'       => 'B2B 采购商城',
                'slug'        => 'b2b',
                'category'    => '电商平台',
                'description' => '为制造企业搭建 B2B 采购商城，支持供应商准入、询比价、合同、订单和对账。',
                'features'    => ['采购周期缩短 45%', '供应商在线率 90%', '采购成本下降 12%'],
                'hot'         => false,
            ],
            [
                'title'       => '农业产业互联网平台',
                'slug'        => 'agri',
                'category'    => '电商平台',
                'description' => '为农业产业带搭建产销对接平台，覆盖基地、加工、仓储、渠道和溯源。',
                'features'    => ['覆盖 30+ 产业基地', '订单履约效率提升 35%', '产品溯源覆盖率 100%'],
                'hot'         => false,
            ],
        ],
        CmsCategoryTypeEnum::ACTIVITY->value => [
            [
                'title'       => '企业数字化转型趋势研讨会',
                'category'    => '技术沙龙',
                'description' => '邀请行业专家分享企业数字化转型的最佳实践，探讨软件定制开发在企业中的应用策略。',
                'features'    => ['线上会议', '2026 年 8 月 25 日 14:00'],
                'hot'         => true,
            ],
            [
                'title'       => '智能协同办公系统 2.0 发布',
                'category'    => '产品发布',
                'description' => '全新升级的协同办公平台，新增 AI 智能助手、多人实时协作编辑、流程自动化等功能。',
                'features'    => ['线上发布会', '2026 年 7 月 15 日 10:00'],
                'hot'         => true,
            ],
            [
                'title'       => '企业数字化转型技术沙龙',
                'category'    => '技术沙龙',
                'description' => '邀请 50+ 企业 CTO 参与，分享数字化实践经验，探讨技术选型与架构设计。',
                'features'    => ['武汉光谷', '2026 年 6 月 20 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '某大型制造企业数字化升级项目启动',
                'category'    => '客户活动',
                'description' => '与知名制造企业达成合作，为其提供定制化 ERP、MES 系统开发与部署服务。',
                'features'    => ['武汉', '2026 年 5 月 10 日'],
                'hot'         => false,
            ],
            [
                'title'       => '客户关系管理系统上线',
                'category'    => '产品发布',
                'description' => '全新 CRM 系统正式上线，支持销售全流程管理、客户数据分析、智能跟进提醒等功能。',
                'features'    => ['线上发布', '2026 年 4 月 22 日 10:00'],
                'hot'         => false,
            ],
            [
                'title'       => '企业软件开发技术分享会',
                'category'    => '技术培训',
                'description' => '分享企业级应用开发的最佳实践，包括架构设计、性能优化、安全加固等主题。',
                'features'    => ['武汉·青山区', '2026 年 3 月 15 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '项目交付平台 3.0 发布',
                'slug'        => 'delivery3',
                'category'    => '产品发布',
                'description' => '项目交付平台升级到 3.0，新增里程碑看板、风险预警、验收清单和交付复盘模板。',
                'features'    => ['线上发布会', '2026 年 2 月 26 日 10:00'],
                'hot'         => true,
            ],
            [
                'title'       => '数据可视化产品发布会',
                'slug'        => 'dataviz',
                'category'    => '产品发布',
                'description' => '发布面向业务团队的数据可视化产品，支持多数据源接入、拖拽分析和移动端查看。',
                'features'    => ['线上直播', '2026 年 2 月 12 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => 'AI 知识库产品发布',
                'slug'        => 'aikb',
                'category'    => '产品发布',
                'description' => '发布企业 AI 知识库产品，支持文档解析、权限检索、问答机器人和答案溯源。',
                'features'    => ['线上发布会', '2026 年 1 月 22 日 10:00'],
                'hot'         => true,
            ],
            [
                'title'       => '软件交付效能沙龙',
                'slug'        => 'efficiency',
                'category'    => '技术沙龙',
                'description' => '围绕需求拆分、持续集成、自动化测试和发布节奏，交流软件交付提效实践。',
                'features'    => ['武汉·光谷', '2026 年 1 月 15 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '数据治理闭门会',
                'slug'        => 'datagov',
                'category'    => '技术沙龙',
                'description' => '邀请企业数据负责人闭门交流，讨论指标口径、主数据、数据质量和权限治理。',
                'features'    => ['武汉', '2025 年 12 月 18 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => 'AI 应用落地沙龙',
                'slug'        => 'aiapp',
                'category'    => '技术沙龙',
                'description' => '从知识库、智能客服到业务助手，交流 AI 应用在企业场景中的落地边界和评估方法。',
                'features'    => ['线上会议', '2025 年 12 月 5 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '金融客户交流会',
                'slug'        => 'finmeet',
                'category'    => '客户活动',
                'description' => '与金融行业客户面对面交流，复盘客户平台、风控和移动端项目的交付经验。',
                'features'    => ['武汉', '2025 年 11 月 20 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '零售客户数字化走访',
                'slug'        => 'retailtalk',
                'category'    => '客户活动',
                'description' => '走进连锁零售客户门店，现场了解收银、库存、会员和门店协同的真实使用情况。',
                'features'    => ['武汉·江汉区', '2025 年 11 月 12 日 10:00'],
                'hot'         => false,
            ],
            [
                'title'       => '医疗行业客户日',
                'slug'        => 'healthday',
                'category'    => '客户活动',
                'description' => '邀请医疗行业客户参访，分享患者服务、运营数据和合规建设的项目实践。',
                'features'    => ['武汉', '2025 年 10 月 28 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '制造业客户参观',
                'slug'        => 'factorytour',
                'category'    => '客户活动',
                'description' => '组织制造业客户参观交付现场，了解生产执行、设备数据和质量管理系统的落地方式。',
                'features'    => ['武汉·经开区', '2025 年 10 月 16 日 10:00'],
                'hot'         => false,
            ],
            [
                'title'       => '前端工程化培训',
                'slug'        => 'frontend',
                'category'    => '技术培训',
                'description' => '面向企业研发团队的前端工程化培训，覆盖组件规范、构建优化、质量检查和发布流程。',
                'features'    => ['线上培训', '2025 年 9 月 25 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => 'API 安全与权限培训',
                'slug'        => 'apisec',
                'category'    => '技术培训',
                'description' => '围绕接口鉴权、越权防护、审计日志和密钥管理，开展 API 安全与权限专项培训。',
                'features'    => ['线上培训', '2025 年 9 月 10 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '项目管理培训',
                'slug'        => 'pmtrain',
                'category'    => '技术培训',
                'description' => '面向交付团队的项目管理培训，覆盖范围控制、里程碑、风险管理和验收组织。',
                'features'    => ['武汉·青山区', '2025 年 8 月 28 日 14:00'],
                'hot'         => false,
            ],
            [
                'title'       => '数据可视化培训',
                'slug'        => 'bivisit',
                'category'    => '技术培训',
                'description' => '面向业务团队的数据可视化培训，讲解指标设计、图表选择、看板搭建和解读方法。',
                'features'    => ['线上培训', '2025 年 8 月 14 日 14:00'],
                'hot'         => false,
            ],
        ],
        CmsCategoryTypeEnum::NORMAL->value => [
            [
                'title'       => 'Movesay 2.0 正式发布，全新 AI 助手上线',
                'slug'        => 'movesay2',
                'category'    => '产品更新',
                'description' => 'Movesay 2.0 带来全新 AI 助手、统一工作台和更完整的开放能力，帮助团队把沟通与交付放在同一个流程里。',
                'features'    => ['AI 助手', '统一工作台', '开放能力'],
                'hot'         => false,
            ],
            [
                'title'       => '移动端 App 全面重构，体验升级',
                'slug'        => 'apprebuild',
                'category'    => '产品更新',
                'description' => '移动端完成全面重构，优化登录、消息、资讯和个人中心链路，弱网环境下的使用体验更稳定。',
                'features'    => ['体验升级', '弱网优化', '多端一致'],
                'hot'         => false,
            ],
            [
                'title'       => '完成 A 轮融资，估值达 5 亿美元',
                'slug'        => 'seriesa',
                'category'    => '公司动态',
                'description' => '公司完成 A 轮融资，资金将用于产品研发、交付体系建设和行业解决方案拓展。',
                'features'    => ['A 轮融资', '研发投入', '交付体系'],
                'hot'         => false,
            ],
            [
                'title'       => '用户突破 1000 万，全球化进程加速',
                'slug'        => 'users10m',
                'category'    => '公司动态',
                'description' => '平台注册用户突破 1000 万，海外访问和本地化能力持续完善。',
                'features'    => ['用户规模', '全球化', '本地化'],
                'hot'         => false,
            ],
            [
                'title'       => 'AI 辅助沟通成为行业新趋势',
                'slug'        => 'aichat',
                'category'    => '行业资讯',
                'description' => 'AI 正在从单点工具进入业务流程，辅助沟通、知识检索和客户服务成为企业关注的重点。',
                'features'    => ['AI 应用', '客户服务', '知识管理'],
                'hot'         => false,
            ],
            [
                'title'       => '企业级安全认证通过 ISO 27001',
                'slug'        => 'isocert',
                'category'    => '公司动态',
                'description' => '公司通过 ISO 27001 信息安全管理体系认证，研发、运维和客户数据管理流程完成体系化校验。',
                'features'    => ['ISO 27001', '信息安全', '合规'],
                'hot'         => false,
            ],
            [
                'title'       => '团队协作功能全新升级',
                'slug'        => 'teamup',
                'category'    => '产品更新',
                'description' => '团队协作功能完成升级，新增任务看板、文件协同和评论提醒，减少跨角色沟通成本。',
                'features'    => ['团队协作', '任务看板', '文件协同'],
                'hot'         => false,
            ],
            [
                'title'       => 'API 开放平台正式上线',
                'slug'        => 'openapi',
                'category'    => '产品更新',
                'description' => 'API 开放平台正式上线，提供统一鉴权、接口文档和调用监控，方便客户系统快速接入。',
                'features'    => ['开放平台', 'API', '统一鉴权'],
                'hot'         => false,
            ],
            [
                'title'       => '移动端 3.0 发布，离线与消息能力升级',
                'slug'        => 'app3',
                'category'    => '产品更新',
                'description' => '移动端 3.0 正式发布，新增离线缓存、消息聚合和更细的权限控制，提升外勤场景可用性。',
                'features'    => ['离线缓存', '消息聚合', '权限控制'],
                'hot'         => false,
            ],
            [
                'title'       => 'API 开放平台 2.0，新增 Webhook 与用量看板',
                'slug'        => 'openplatform2',
                'category'    => '产品更新',
                'description' => '开放平台升级到 2.0，新增 Webhook 事件订阅、调用用量看板和更清晰的错误码说明。',
                'features'    => ['Webhook', '用量看板', '错误码'],
                'hot'         => false,
            ],
            [
                'title'       => '智能搜索上线，支持跨频道内容检索',
                'slug'        => 'intelligentsearch',
                'category'    => '产品更新',
                'description' => '站内智能搜索上线，支持产品、服务、案例、资讯和活动的跨频道检索，并优化了搜索结果排序。',
                'features'    => ['智能搜索', '跨频道', '结果排序'],
                'hot'         => false,
            ],
            [
                'title'       => '武汉研发中心启用，交付团队扩容',
                'slug'        => 'wuhancenter',
                'category'    => '公司动态',
                'description' => '武汉研发中心正式启用，研发与交付团队进一步扩容，承接华中区域客户的项目交付。',
                'features'    => ['武汉研发中心', '团队扩容', '区域交付'],
                'hot'         => false,
            ],
            [
                'title'       => '渠道合作伙伴计划启动',
                'slug'        => 'partner',
                'category'    => '公司动态',
                'description' => '渠道合作伙伴计划启动，面向区域服务商开放产品培训、项目支持和联合交付能力。',
                'features'    => ['渠道合作', '伙伴计划', '联合交付'],
                'hot'         => false,
            ],
            [
                'title'       => '客户成功团队成立，服务响应再提速',
                'slug'        => 'success',
                'category'    => '公司动态',
                'description' => '客户成功团队成立，建立上线后回访、问题分级和持续优化机制，服务响应进一步提速。',
                'features'    => ['客户成功', '服务响应', '持续优化'],
                'hot'         => false,
            ],
            [
                'title'       => '年度技术开放日开放报名',
                'slug'        => 'openday',
                'category'    => '公司动态',
                'description' => '年度技术开放日开放报名，将分享软件交付、数据平台和 AI 应用的最新实践。',
                'features'    => ['技术开放日', '实践分享', '报名'],
                'hot'         => false,
            ],
            [
                'title'       => '软件外包从人力交付转向结果交付',
                'slug'        => 'outsourcing',
                'category'    => '行业资讯',
                'description' => '软件外包正在从按人月计费转向按结果交付，范围、验收和持续运营能力成为合作的关键。',
                'features'    => ['软件外包', '结果交付', '验收'],
                'hot'         => false,
            ],
            [
                'title'       => 'AI 编程工具正在改变研发协作方式',
                'slug'        => 'aicoding',
                'category'    => '行业资讯',
                'description' => 'AI 编程工具正在进入需求分析、编码、测试和文档环节，团队需要重新设计评审与质量门槛。',
                'features'    => ['AI 编程', '研发协作', '质量门槛'],
                'hot'         => false,
            ],
            [
                'title'       => '企业数据安全治理的三个优先级',
                'slug'        => 'datasec',
                'category'    => '行业资讯',
                'description' => '企业数据安全治理应先明确数据分级、权限边界和审计闭环，再谈工具和平台建设。',
                'features'    => ['数据安全', '权限边界', '审计'],
                'hot'         => false,
            ],
            [
                'title'       => '低代码不是万能，边界在哪里',
                'slug'        => 'lowcode',
                'category'    => '行业资讯',
                'description' => '低代码适合标准化程度高、变化快的业务场景，但复杂流程和深度集成仍需专业开发。',
                'features'    => ['低代码', '适用边界', '系统集成'],
                'hot'         => false,
            ],
            [
                'title'       => '数字化转型先做流程还是先做系统',
                'slug'        => 'digitaltrans',
                'category'    => '行业资讯',
                'description' => '数字化转型应从业务目标和流程瓶颈出发，先明确问题和验收，再决定系统建设顺序。',
                'features'    => ['数字化转型', '流程优化', '系统建设'],
                'hot'         => false,
            ],
        ],

    ];

    /**
     * 命令配置
     */
    protected function configure(): void
    {
        $this->setName('cms:channel-seed')
            ->setDescription('把官网静态产品 / 服务 / 案例 / 活动 / 资讯内容迁入 CMS（幂等）');
    }

    /**
     * 命令执行
     */
    protected function execute(Input $input, Output $output): int
    {
        $categoryCount = 0;
        $articleCount  = 0;
        $categoryIds   = [];

        foreach (self::CHANNELS as $type => $channel) {
            $parent = Db::name('cms_category')
                ->where('type', $type)
                ->where('pid', 0)
                ->where('name', $channel['name'])
                ->find();

            if (empty($parent)) {
                $parentId = (int) Db::name('cms_category')->insertGetId([
                    'pid'         => 0,
                    'name'        => $channel['name'],
                    'type'        => $type,
                    'description' => $channel['desc'],
                    'status'      => CmsStatusEnum::SHOW->value,
                    'is_show'     => 1,
                    'sort'        => 100,
                    'remark'      => '由 cms:channel-seed 从官网静态内容迁入',
                ]);
                $categoryCount++;
            } else {
                $parentId = (int) $parent['id'];
            }

            $categoryIds[$type][$channel['name']] = $parentId;

            foreach ($channel['children'] as $index => $childName) {
                $child = Db::name('cms_category')
                    ->where('pid', $parentId)
                    ->where('name', $childName)
                    ->find();

                if (empty($child)) {
                    $childId = (int) Db::name('cms_category')->insertGetId([
                        'pid'         => $parentId,
                        'name'        => $childName,
                        'type'        => $type,
                        'description' => $childName,
                        'status'      => CmsStatusEnum::SHOW->value,
                        'is_show'     => 1,
                        'sort'        => 90 - $index * 10,
                        'remark'      => '由 cms:channel-seed 从官网静态内容迁入',
                    ]);
                    $categoryCount++;
                } else {
                    $childId = (int) $child['id'];
                }

                $categoryIds[$type][$childName] = $childId;
            }
        }

        // 资讯栏目来自历史迁移，是顶层栏目，不跟随频道父栏目重新建树
        $categoryIds[CmsCategoryTypeEnum::NORMAL->value] = Db::name('cms_category')
            ->where('type', CmsCategoryTypeEnum::NORMAL->value)
            ->where('pid', 0)
            ->column('id', 'name');

        foreach (self::ARTICLES as $type => $articles) {
            foreach ($articles as $index => $article) {
                $fallbackName = self::CHANNELS[$type]['name'] ?? '';
                $cid = $categoryIds[$type][$article['category']]
                    ?? ('' !== $fallbackName ? ($categoryIds[$type][$fallbackName] ?? 0) : 0);
                if ($cid <= 0) {
                    continue;
                }

                $exists = Db::name('cms_article')
                    ->where('cid', $cid)
                    ->where('title', $article['title'])
                    ->find();

                $seedSlug = (string) ($article['slug'] ?? self::LEGACY_SLUGS[$article['title']] ?? '');

                if (!empty($exists)) {
                    // 历史文章按标题补短 slug，保证旧地址收敛到新详情页
                    if ('' !== $seedSlug && ($exists['slug'] ?? null) !== $seedSlug) {
                        Db::name('cms_article')->where('id', (int) $exists['id'])->update(['slug' => $seedSlug]);
                    }
                    continue;
                }

                $content = '<p>' . $this->e($article['description']) . '</p>';
                if (!empty($article['features'])) {
                    $content .= '<h3>核心内容</h3><ul>';
                    foreach ($article['features'] as $feature) {
                        $content .= '<li>' . $this->e($feature) . '</li>';
                    }
                    $content .= '</ul>';
                }

                Db::name('cms_article')->insert([
                    'cid'             => $cid,
                    'title'           => $article['title'],
                    'slug'            => '' !== $seedSlug ? $seedSlug : null,
                    'description'     => $article['description'],
                    'content'         => $content,
                    'author'          => '动说科技',
                    'status'          => CmsArticleStatusEnum::PUBLISHED->value,
                    'audit_status'    => 1,
                    'is_show'         => 1,
                    'is_top'          => 0,
                    'is_recommend'    => !empty($article['hot']) ? 1 : 0,
                    'is_comment'      => 0,
                    'publish_time'    => date('Y-m-d H:i:s', strtotime('-' . ($index * 3) . ' days')),
                    'sort'            => 100 - $index,
                    'seo_title'       => $article['title'],
                    'seo_description' => $article['description'],
                    'seo_keywords'    => $article['title'] . ',动说科技',
                ]);
                $articleCount++;
            }
        }

        SeoSnapshotService::rebuildAll();

        $output->writeln(sprintf(
            '[cms:channel-seed] 新增栏目 %d 个、文章 %d 篇，SEO 快照已重建',
            $categoryCount,
            $articleCount
        ));

        return 0;
    }

    /**
     * HTML 转义
     */
    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
