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

namespace Sylius\Grid\Twig;

use Sylius\Grid\Templating\Helper\BulkActionGridHelper;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class BulkActionGridExtension extends AbstractExtension
{
    private BulkActionGridHelper $bulkActionGridHelper;

    public function __construct(BulkActionGridHelper $bulkActionGridHelper)
    {
        $this->bulkActionGridHelper = $bulkActionGridHelper;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'sylius_grid_render_bulk_action',
                [$this->bulkActionGridHelper, 'renderBulkAction'],
                ['is_safe' => ['html']],
            ),
        ];
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Twig\BulkActionGridExtension::class, false)) {
    class_alias(BulkActionGridExtension::class, \Sylius\Bundle\GridBundle\Twig\BulkActionGridExtension::class);
}
