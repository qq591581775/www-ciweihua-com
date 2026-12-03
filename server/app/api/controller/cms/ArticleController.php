<?php

declare(strict_types=1);

namespace app\api\controller\cms;

use app\BaseController;
use app\common\logic\cms\CmsArticleLogic;

/**
 * 内容文章（前台：列表与详情，只读）
 */
class ArticleController extends BaseController
{
    protected array $noNeedLogin = ['lists','detail'];
    /**
     * 文章列表（cid 含子栏目，keyword 搜标题，排序与页宽由后端定）
     */
    public function lists()
    {
        return $this->success((new CmsArticleLogic())->frontLists($this->request->get()));
    }

    /**
     * 文章详情（含正文，打开一次实际浏览量 +1；产品 / 服务按 slug 查询）
     */
    public function detail()
    {
        $terminal = (string) $this->request->get('terminal', 'web');

        return $this->success((new CmsArticleLogic())->frontDetail(
            (int) $this->request->get('id'),
            in_array($terminal, ['web', 'wap'], true) ? $terminal : 'web',
            true,
            trim((string) $this->request->get('slug', ''))
        ));
    }
}
