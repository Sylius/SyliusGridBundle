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

namespace Sylius\Grid\Renderer;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\View\GridViewInterface;

interface BulkActionGridRendererInterface
{
    /**
     * @param mixed|null $data
     */
    public function renderBulkAction(GridViewInterface $gridView, Action $bulkAction, $data = null): string;
}

if (!class_exists(\Sylius\Component\Grid\Renderer\BulkActionGridRendererInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Renderer\BulkActionGridRendererInterface::class, false)) {
    class_alias(BulkActionGridRendererInterface::class, \Sylius\Component\Grid\Renderer\BulkActionGridRendererInterface::class);
}
