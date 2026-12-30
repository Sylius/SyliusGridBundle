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

namespace Standalone\Grid;

use Standalone\Data\PlanetProvider;
use Sylius\Grid\Attribute\AsGrid;
use Sylius\Grid\Builder\Field\StringField;
use Sylius\Grid\Builder\GridBuilderInterface;

#[AsGrid(name: 'planet', provider: PlanetProvider::class)]
final class PlanetGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder->withFields(StringField::create('name'));
    }
}
