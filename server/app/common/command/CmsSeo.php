<?php

declare(strict_types=1);

namespace app\common\command;

use app\common\service\cms\SeoSnapshotService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * CMS SEO 快照重建命令
 *
 * 用法：
 *     php think cms:seo
 */
class CmsSeo extends Command
{
    /**
     * 命令配置
     */
    protected function configure(): void
    {
        $this->setName('cms:seo')->setDescription('重建 CMS 文章、单页、协议与频道的静态 SEO 快照');
    }

    /**
     * 命令执行
     *
     * @param Input  $input
     * @param Output $output
     * @return int
     */
    protected function execute(Input $input, Output $output): int
    {
        $result = SeoSnapshotService::rebuildAll();

        $output->writeln(sprintf(
            '[cms:seo] 文章 %d、单页 %d、协议 %d、频道 %d、sitemap %d 条',
            $result['articles'],
            $result['pages'],
            $result['agreements'],
            $result['lists'],
            $result['sitemap']
        ));

        if (!empty($result['errors'])) {
            foreach ($result['errors'] as $error) {
                $output->writeln('<error>[cms:seo] ' . $error . '</error>');
            }
        }

        return 0;
    }
}
