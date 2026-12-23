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

namespace Sylius\Grid\Sorting;

use Sylius\Grid\Data\DataSourceInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

interface SorterInterface
{
    public function sort(DataSourceInterface $dataSource, Grid $grid, Parameters $parameters): void;
}

if (!class_exists(\Sylius\Component\Grid\Sorting\SorterInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Sorting\SorterInterface::class, false)) {
    class_alias(SorterInterface::class, \Sylius\Component\Grid\Sorting\SorterInterface::class);
}
