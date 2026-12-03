<?php

declare(strict_types=1);

namespace app\common\logic\cms;

use app\BaseLogic;
use app\common\exception\BusinessException;
use app\common\model\cms\CmsAgreementConsent;
use app\common\model\cms\CmsAgreementVersion;
use app\common\model\cms\CmsCategory;

/**
 * 协议同意记录逻辑
 */
class CmsAgreementConsentLogic extends BaseLogic
{
    public const SCENE_REGISTER = 'register';

    public const SCENE_VIEW = 'view';

    /**
     * 同意记录汇总
     *
     * @param int $categoryId
     * @return array
     */
    public static function stat(int $categoryId = 0): array
    {
        $query = CmsAgreementConsent::where([]);
        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        return [
            'total'     => (clone $query)->count(),
            'today'     => (clone $query)->where('create_time', '>=', date('Y-m-d 00:00:00'))->count(),
            'users'     => (clone $query)->distinct(true)->count('user_id'),
            'versions'  => (clone $query)->distinct(true)->count('version_id'),
        ];
    }

    /**
     * 同意记录列表
     *
     * @param array $params
     * @return array
     */
    public function lists(array $params = []): array
    {
        [$pageNo, $pageSize] = $this->buildFrontParams($params);
        $categoryId = (int) ($params['category_id'] ?? 0);
        $userId = trim((string) ($params['user_id'] ?? ''));
        $scene = trim((string) ($params['scene'] ?? ''));

        $query = CmsAgreementConsent::alias('c')
            ->leftJoin('user u', 'u.id = c.user_id')
            ->leftJoin('cms_category a', 'a.id = c.category_id');

        if ($categoryId > 0) {
            $query->where('c.category_id', $categoryId);
        }
        if ('' !== $userId) {
            $query->where('c.user_id', (int) $userId);
        }
        if ('' !== $scene) {
            $query->where('c.scene', $scene);
        }

        $count = (clone $query)->count();
        $lists = $query
            ->field('c.id,c.user_id,c.category_id,c.version_id,c.version,c.scene,c.terminal,c.ip,c.user_agent,c.create_time,a.name as agreement_name,a.slug,u.sn,u.nickname')
            ->page($pageNo, $pageSize)
            ->order('c.id', 'desc')
            ->select()
            ->toArray();

        foreach ($lists as &$row) {
            $row['user_label'] = $row['nickname'] ?: $row['sn'] ?: ('用户#' . $row['user_id']);
        }
        unset($row);

        return [
            'count' => $count,
            'lists' => $lists,
        ];
    }

    /**
     * 记录一次同意
     *
     * 同一用户 + 协议 + 版本 + 场景只留首次记录，重复点「同意」不追加噪声。
     *
     * @param int    $userId
     * @param int    $categoryId
     * @param int    $versionId
     * @param string $scene
     * @param string $terminal
     * @return array
     */
    public static function record(
        int $userId,
        int $categoryId,
        int $versionId,
        string $scene = self::SCENE_VIEW,
        string $terminal = 'web'
    ): array {
        if (!in_array($scene, [self::SCENE_REGISTER, self::SCENE_VIEW], true)) {
            throw new BusinessException('同意场景不正确');
        }

        $version = CmsAgreementVersion::findOrEmpty($versionId);
        if ($version->isEmpty() || (int) $version->category_id !== $categoryId) {
            throw new BusinessException('协议版本不存在');
        }

        $exists = CmsAgreementConsent::where('user_id', $userId)
            ->where('category_id', $categoryId)
            ->where('version_id', $versionId)
            ->where('scene', $scene)
            ->findOrEmpty();
        if (!$exists->isEmpty()) {
            return $exists->toArray();
        }

        $request = request();
        $row = CmsAgreementConsent::create([
            'user_id'     => $userId,
            'category_id' => $categoryId,
            'version_id'  => $versionId,
            'version'     => (string) $version->version,
            'scene'       => $scene,
            'terminal'    => in_array($terminal, ['web', 'wap'], true) ? $terminal : 'web',
            'ip'          => (string) $request->ip(),
            'user_agent'  => mb_substr((string) $request->header('user-agent', ''), 0, 255),
        ]);

        return $row->toArray();
    }

    /**
     * 注册时按全部启用协议批量记录同意
     *
     * 注册页只勾一个「已阅读并同意」，服务端按当前所有显示中的协议逐条落记录，
     * 不依赖前端传协议数量，后续新增协议也能被同一次注册覆盖。
     *
     * @param int    $userId
     * @param string $terminal
     * @return int
     */
    public static function recordRegister(int $userId, string $terminal = 'web'): int
    {
        $categories = CmsCategory::where('type', \app\common\enum\cms\CmsCategoryTypeEnum::AGREEMENT->value)
            ->where('status', \app\common\enum\cms\CmsStatusEnum::SHOW->value)
            ->field('id,name,slug,content,description')
            ->select();

        if ($categories->isEmpty()) {
            return 0;
        }

        $count = 0;
        foreach ($categories as $category) {
            $version = CmsAgreementVersionLogic::latestPublished((int) $category->id);
            if (empty($version)) {
                $version = CmsAgreementVersionLogic::ensureBaseline($category);
            }
            if (empty($version)) {
                continue;
            }

            $exists = CmsAgreementConsent::where('user_id', $userId)
                ->where('category_id', (int) $category->id)
                ->where('version_id', (int) $version['id'])
                ->where('scene', self::SCENE_REGISTER)
                ->count();
            if ($exists > 0) {
                continue;
            }

            self::record(
                $userId,
                (int) $category->id,
                (int) $version['id'],
                self::SCENE_REGISTER,
                $terminal
            );
            $count++;
        }

        return $count;
    }

    /**
     * 当前用户对某协议的同意状态
     *
     * @param int $userId
     * @param int $categoryId
     * @return array
     */
    public static function status(int $userId, int $categoryId): array
    {
        $latest = CmsAgreementVersionLogic::latestPublished($categoryId);
        if (empty($latest)) {
            return ['version_id' => 0, 'version' => '', 'agreed' => false, 'agreed_at' => ''];
        }

        $consent = CmsAgreementConsent::where('user_id', $userId)
            ->where('category_id', $categoryId)
            ->where('version_id', (int) $latest['id'])
            ->order('id', 'desc')
            ->findOrEmpty();

        return [
            'version_id' => (int) $latest['id'],
            'version'    => (string) $latest['version'],
            'agreed'     => !$consent->isEmpty(),
            'agreed_at'  => $consent->isEmpty() ? '' : (string) $consent->create_time,
        ];
    }
}
