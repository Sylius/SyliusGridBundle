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

namespace Sylius\Bundle\GridBundle\Tui;

use Sylius\Bundle\GridBundle\Grid\GridInterface as LegacyGridInterface;
use Sylius\Component\Grid\GridInterface;
use Sylius\Component\Grid\Tui\GridCodesProviderInterface;
use Symfony\Contracts\Service\ServiceProviderInterface;

/**
 * The codes of the grids, configured or defined as services.
 *
 * @experimental
 */
final class GridCodesProvider implements GridCodesProviderInterface
{
    /**
     * @param ServiceProviderInterface<mixed> $taggedGrids
     * @param array<string, mixed> $gridConfigurations
     */
    public function __construct(
        private readonly ServiceProviderInterface $taggedGrids,
        private readonly array $gridConfigurations,
    ) {
    }

    public function getCodes(): array
    {
        $codes = array_keys($this->gridConfigurations);

        foreach (array_keys($this->taggedGrids->getProvidedServices()) as $id) {
            $grid = $this->taggedGrids->get($id);

            if ($grid instanceof LegacyGridInterface) {
                $codes[] = $grid::getName();
            }

            if ($grid instanceof GridInterface) {
                $codes[] = $grid->getName();
            }
        }

        $codes = array_values(array_unique(array_map('strval', $codes)));
        sort($codes);

        return $codes;
    }
}
