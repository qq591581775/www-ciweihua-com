<?php

declare(strict_types=1);

namespace app\common\logic\user;

use app\BaseLogic;
use app\common\enum\user\UserIdentityStatusEnum;
use app\common\enum\user\UserSexEnum;
use app\common\exception\BusinessException;
use app\common\model\user\UserIdentity;
use app\common\logic\sys\SysFileLogic;

/**
 * 用户实名认证逻辑
 *
 * 一个用户一行，重复提交覆盖上一行的内容并把状态退回待审核；已通过的唯一出口是后台先退回。
 * 后台只做审核与删除，不代用户提交——替用户填一个没见过的证件号，等于平台自己造了一份假实名。
 */
class UserIdentityLogic extends BaseLogic
{
    // 列表/详情关联带出的用户列：整行 user 会把 password 哈希一起塞进响应，界面只用用户名
    protected const USER_FIELDS = ['id', 'username'];

    // 列表与详情一起下发的派生字段：模型获取器算出来的虚拟列，不入库
    protected const APPEND_FIELDS = [
        'status_desc',
        'status_color',
        'sex_desc',
        'sex_color',
        'region_desc',
        'face_image_desc',
        'front_image_desc',
        'back_image_desc',
    ];

    // 列表筛选项（与后台列表的栏目一一对应）
    protected const LISTS_WHERE = [
        'id'          => 'int',
        'name'        => 'like',
        'id_card'     => 'like',
        'sex'         => 'int',
        'nation'      => 'str',
        'address'     => 'like',
        'birthday'    => 'time',
        'status'      => 'int',
        'create_time' => 'time',
        'update_time' => 'time',
    ];

    // 审核时可一并覆盖的文本栏位：证件上才有、或证件号推不出/推错了要改判的几列。
    // 弹窗里这几栏是输入框，默认值取识别结果，改了才提交；传空串表示审核员把这个值清掉
    protected const AUDIT_TEXT_FIELDS = [
        'nation',
        'address',
        'issue_authority',
        'valid_period',
        'province',
        'city',
        'district',
    ];

    // 审核时可改判的两列：sex 是非空 tinyint、birthday 是日期列，不能按空串写
    protected const AUDIT_TYPED_FIELDS = [
        'sex',
        'birthday',
    ];

    /**
     * 实名列表（后台）
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params): array
    {
        $where = $this->buildWhere($params, self::LISTS_WHERE);

        // 「用户」框一个顶四个：用户ID（关键词为纯数字时精确匹配）/ 用户名 / 手机号 / 昵称。
        // 真实姓名与证件号是实名记录自己的列，各有独立输入框，不混进这里
        $kw = trim((string) ($params['user_name'] ?? ''));

        [$pageNo, $pageSize, $sortField, $sortOrder] = $this->buildParams($params);

        $query = $this->applyUserKeyword(UserIdentity::where($where), $kw);

        $count = (clone $query)->count();
        $lists = $query
            ->with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->append(self::APPEND_FIELDS)
            ->page($pageNo, $pageSize)
            ->order($sortField, $sortOrder)
            ->select()
            ->toArray()
        ;

        // 用户名从关联拍平一份，供后台列表与导出直接取用
        foreach ($lists as &$item) {
            $item['username'] = $item['user']['username'] ?? '';
        }
        unset($item);

        return [
            'lists'  => $lists,
            'count'  => $count,
            // 状态页签的总数：条件里不能带 status，否则点了某个页签其余页签全归零
            'extend' => $this->statusTabCounts(array_diff_key(self::LISTS_WHERE, ['status' => true]), $params, $kw),
        ];
    }

    /**
     * 实名详情（后台）
     *
     * @param array $params
     * @return array
     */
    public static function detail(array $params): array
    {
        $detail = UserIdentity::with(['user' => fn ($q) => $q->field(self::USER_FIELDS)])
            ->where('id', (int) $params['id'])
            ->append(self::APPEND_FIELDS)
            ->findOrEmpty()
            ->toArray()
        ;

        // 与 lists 同一口径拍平用户名，详情抽屉不必再判嵌套
        if (!empty($detail)) {
            $detail['username'] = $detail['user']['username'] ?? '';
        }

        return $detail;
    }

    /**
     * 审核实名（状态与补齐栏位一次写入，单行单条 UPDATE 本身就是原子的）
     *
     * @param array $params
     * @return bool
     */
    public static function audit(array $params): bool
    {
        $row = UserIdentity::findOrEmpty((int) $params['id']);
        if ($row->isEmpty()) {
            throw new BusinessException('实名记录不存在');
        }

        $status   = (int) $params['status'];
        $rejected = UserIdentityStatusEnum::REJECTED->value === $status;
        if ($rejected && '' === trim((string) ($params['reject_reason'] ?? ''))) {
            throw new BusinessException('请填写驳回原因');
        }

        $data = [
            'status'        => $status,
            'reject_reason' => $rejected ? trim((string) $params['reject_reason']) : '',
        ];
        foreach (self::AUDIT_TEXT_FIELDS as $field) {
            if (array_key_exists($field, $params)) {
                $data[$field] = trim((string) $params[$field]);
            }
        }
        foreach (self::AUDIT_TYPED_FIELDS as $field) {
            if (!array_key_exists($field, $params)) {
                continue;
            }
            $value = trim((string) $params[$field]);
            if ('sex' === $field) {
                // 性别只认枚举值，清空没意义（列本身非空、默认 0）
                if ('' !== $value) {
                    $data['sex'] = (int) $value;
                }

                continue;
            }
            // 生日是日期列，空串写不进去，只能落 NULL
            $data['birthday'] = '' === $value ? null : $value;
        }
        $row->save($data);

        return true;
    }

    /**
     * 删除实名记录（后台，硬删除）
     *
     * 这张表存的是姓名与证件号，保留历史行等于把已删除用户的证件信息一直压在库里；
     * 实名本身也不是审计轨迹——谁在什么时候提交过，看用户日志，不看这张当前态表。
     *
     * @param array $params
     * @return bool
     */
    public static function delete(array $params): bool
    {
        $ids = array_values(array_filter(array_map('intval', (array) $params['id'])));
        if (empty($ids)) {
            throw new BusinessException('参数缺失');
        }

        UserIdentity::destroy($ids);

        return true;
    }

    /**
     * 我的实名认证（用户端，只返回本人一行）
     *
     * @param int $userId 当前登录用户ID（来自令牌，不取请求入参）
     * @return array
     */
    public static function selfInfo(int $userId): array
    {
        $row = UserIdentity::where('user_id', $userId)
            ->append(self::APPEND_FIELDS)
            ->findOrEmpty();

        return $row->isEmpty() ? [] : $row->toArray();
    }

    /**
     * 提交/更新实名认证（用户端）
     *
     * 无记录则新建；待审核或已驳回可重新提交；已通过禁止修改。
     * 性别、生日、省市区都不接收前端传值，一律由证件号现算——用户填的这两栏只能用来蒙系统。
     *
     * @param int   $userId
     * @param array $params
     * @return bool
     */
    public static function setSelf(int $userId, array $params): bool
    {
        $row = UserIdentity::where('user_id', $userId)->findOrEmpty();

        $idCard = strtoupper(trim((string) $params['id_card']));
        self::checkIdCardUsed($idCard, $userId);
        [$sex, $birthday] = self::parseIdCard($idCard);
        [$province, $city, $district] = self::resolveRegion($idCard);

        $old = $row->isEmpty() ? [] : $row->toArray();
        // 区划字典是老区划口径，约三成证件号推不出区县；这些空缺是审核员在后台补录的，
        // 用户重新提交时不能把补好的值又冲成空，所以重算不出就沿用库里已有值
        $keep = fn (string $field, string $fresh): string => '' !== $fresh ? $fresh : (string) ($old[$field] ?? '');

        $data = [
            'user_id'       => $userId,
            'name'          => trim((string) $params['name']),
            'id_card'       => $idCard,
            'sex'           => $sex,
            'birthday'      => $birthday,
            'nation'        => $keep('nation', ''),
            'address'       => $keep('address', ''),
            'province'      => $keep('province', $province),
            'city'          => $keep('city', $city),
            'district'      => $keep('district', $district),
            'issue_authority' => $keep('issue_authority', ''),
            'valid_period'  => $keep('valid_period', ''),
            // 上传接口回的是带域名的完整地址，入库前一律去域名（与头像同一口径）：
            // 换域名或换存储时，库里存的绝对地址会整批变死链，展示再由模型获取器补回域名
            'front_image'   => SysFileLogic::setFileUrl(trim((string) ($params['front_image'] ?? ''))),
            'back_image'    => SysFileLogic::setFileUrl(trim((string) ($params['back_image'] ?? ''))),
            'face_image'    => SysFileLogic::setFileUrl(trim((string) ($params['face_image'] ?? ''))),
            // 重新提交就是一张新脸，状态一律退回待审核，驳回原因同时作废
            'status'        => UserIdentityStatusEnum::PENDING->value,
            'reject_reason' => '',
        ];

        if ($row->isEmpty()) {
            UserIdentity::create($data);

            return true;
        }

        if (UserIdentityStatusEnum::VERIFIED->value === (int) $row->status) {
            throw new BusinessException('实名认证已通过，无法修改');
        }

        $row->save($data);

        return true;
    }

    /**
     * 省市区三级联动字典（后台审核弹窗的区划输入框用）
     *
     * 与 resolveRegion() 同源同口径：节点取值就是地名（库里存的是地名，不是区划码）；
     * 「省直辖县级行政区划」这类占位市（市名为空）不进树，它名下的区县直接挂到省下，
     * 跟「市留空、区县照填」的算法一致；没有区县的市（东莞、中山这类直筒子市）自身就是末级。
     *
     * @return array
     */
    public static function regionOptions(): array
    {
        $dict = require __DIR__ . '/../../data/id_card_region.php';

        // 区县按 6 位码的前 4 位归到所属市名下
        $distByCity = [];
        foreach ($dict['dist'] as $code6 => $name) {
            $distByCity[substr((string) $code6, 0, 4)][] = ['value' => $name, 'label' => $name, 'kind' => 'dist'];
        }

        $prov = [];
        foreach ($dict['prov'] as $code2 => $name) {
            $prov[(string) $code2] = ['value' => $name, 'label' => $name, 'kind' => 'prov', 'children' => []];
        }

        foreach ($dict['city'] as $code4 => [$provName, $cityName]) {
            $code2 = substr((string) $code4, 0, 2);
            if (!isset($prov[$code2])) {
                continue;
            }
            $children = $distByCity[(string) $code4] ?? [];
            if ('' === $cityName) {
                foreach ($children as $dist) {
                    $prov[$code2]['children'][] = $dist;
                }

                continue;
            }
            $node = ['value' => $cityName, 'label' => $cityName, 'kind' => 'city'];
            if ($children) {
                $node['children'] = $children;
            }
            $prov[$code2]['children'][] = $node;
        }

        return array_map(
            static function (array $province) {
                if (empty($province['children'])) {
                    unset($province['children']);
                }

                return $province;
            },
            array_values($prov)
        );
    }

    /**
     * 状态页签计数：一次 GROUP BY 拿全部状态的行数，不做全表 column()
     *
     * @param array  $fields
     * @param array  $params
     * @param string $kw
     * @return array
     */
    protected function statusTabCounts(array $fields, array $params, string $kw): array
    {
        $rows = $this->applyUserKeyword(UserIdentity::where($this->buildWhere($params, $fields)), $kw)
            ->field('status, COUNT(*) AS num')
            ->group('status')
            ->select()
            ->toArray()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts['status_' . (int) $row['status']] = (int) $row['num'];
        }

        return array_merge(['total' => array_sum($counts)], $counts);
    }

    /**
     * 「用户」关键词：EXISTS 半连接，口径与 UserAddressLogic::applyUserKeyword 一致
     *
     * 先查命中用户再拼 IN 的写法在关键词稍宽时会踩 MySQL 1390（占位符过多），
     * EXISTS 走子查询，峰值内存只有几 M。
     *
     * @param \think\db\Query $query
     * @param string          $kw
     * @return \think\db\Query
     */
    protected function applyUserKeyword($query, string $kw)
    {
        if ('' === $kw) {
            return $query;
        }

        $like  = '%' . $kw . '%';
        $conds = ['u.username LIKE ?', 'u.mobile LIKE ?', 'u.nickname LIKE ?'];
        $binds = [$like, $like, $like];
        if (ctype_digit($kw)) {
            $conds[] = 'u.id = ?';
            $binds[] = (int) $kw;
        }

        return $query->whereRaw('EXISTS (SELECT 1 FROM user u WHERE u.id = user_identity.user_id AND ('
            . implode(' OR ', $conds) . '))', $binds);
    }

    /**
     * 从身份证号识别性别与生日
     *
     * 18 位取第 17 位定性别、7-14 位是出生年月日；15 位是旧号，顺序码在第 15 位、
     * 出生年只有两位（按 19 补世纪）。
     *
     * @param string $idCard
     * @return array
     */
    protected static function parseIdCard(string $idCard): array
    {
        // 末位校验码可能是字母 X，先统一成大写再匹配，避免 x/X 两种写法走出不一样的结果
        $idCard = strtoupper(trim($idCard));

        if (preg_match('/^\d{17}[\dX]$/', $idCard)) {
            [$sexDigit, $birthday] = [16, substr($idCard, 6, 4) . '-' . substr($idCard, 10, 2) . '-' . substr($idCard, 12, 2)];
        } elseif (preg_match('/^\d{15}$/', $idCard)) {
            [$sexDigit, $birthday] = [14, '19' . substr($idCard, 6, 2) . '-' . substr($idCard, 8, 2) . '-' . substr($idCard, 10, 2)];
        } else {
            throw new BusinessException('身份证号格式不正确');
        }

        if (!checkdate((int) substr($birthday, 5, 2), (int) substr($birthday, 8, 2), (int) substr($birthday, 0, 4))) {
            throw new BusinessException('身份证号出生日期无效');
        }

        return [
            ((int) $idCard[$sexDigit]) % 2 === 1 ? UserSexEnum::MEN->value : UserSexEnum::WOMAN->value,
            $birthday,
        ];
    }

    /**
     * 从身份证号前 6 位（GB/T 2260 地址码）识别省 / 市 / 区县
     *
     * 前 4 位查得到市就用市表里的省，查不到退到前 2 位的省表；前 6 位查不到则区县留空。
     *
     * @param string $idCard
     * @return array
     */
    protected static function resolveRegion(string $idCard): array
    {
        static $dict = null;
        $dict ??= require __DIR__ . '/../../data/id_card_region.php';

        $city = $dict['city'][substr($idCard, 0, 4)] ?? null;

        return [
            $city[0] ?? $dict['prov'][substr($idCard, 0, 2)] ?? '',
            $city[1] ?? '',
            $dict['dist'][substr($idCard, 0, 6)] ?? '',
        ];
    }

    /**
     * 同一个证件号不能挂在两个账号的已认证实名上
     *
     * 只比已通过的记录：待审核与已驳回的还会被本人重新提交，拦住了反而让审核员看不清谁先报的。
     *
     * @param string $idCard
     * @param int    $userId
     * @return void
     */
    private static function checkIdCardUsed(string $idCard, int $userId): void
    {
        $used = UserIdentity::where('id_card', $idCard)
            ->where('user_id', '<>', $userId)
            ->where('status', UserIdentityStatusEnum::VERIFIED->value)
            ->count();
        if ($used > 0) {
            throw new BusinessException('该身份证号已完成实名认证，不能再用本账号提交');
        }
    }
}
