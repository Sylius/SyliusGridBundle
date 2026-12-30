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

namespace Standalone\Data;

use Sylius\Grid\Data\DataProviderInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

final class PlanetProvider implements DataProviderInterface
{
    /**
     * @return list<array{name: string}>
     */
    public function getData(Grid $grid, Parameters $parameters): array
    {
        return [['name' => 'Mercury'], ['name' => 'Venus']];
    }
}
