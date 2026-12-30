<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Grid\Templating\Helper;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\Renderer\BulkActionGridRendererInterface;
use Sylius\Grid\View\GridView;

/**
 * @final
 */
class BulkActionGridHelper
{
    private BulkActionGridRendererInterface $bulkActionGridRenderer;

    public function __construct(BulkActionGridRendererInterface $bulkActionGridRenderer)
    {
        $this->bulkActionGridRenderer = $bulkActionGridRenderer;
    }

    /**
     * @param mixed|null $data
     */
    public function renderBulkAction(GridView $gridView, Action $bulkAction, $data = null): string
    {
        return $this->bulkActionGridRenderer->renderBulkAction($gridView, $bulkAction, $data);
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Templating\Helper\BulkActionGridHelper::class, false)) {
    class_alias(BulkActionGridHelper::class, \Sylius\Bundle\GridBundle\Templating\Helper\BulkActionGridHelper::class);
}
