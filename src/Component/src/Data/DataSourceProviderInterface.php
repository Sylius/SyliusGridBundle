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

namespace Sylius\Grid\Data;

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

interface DataSourceProviderInterface
{
    public function getDataSource(Grid $grid, Parameters $parameters): DataSourceInterface;
}

if (!class_exists(\Sylius\Component\Grid\Data\DataSourceProviderInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Data\DataSourceProviderInterface::class, false)) {
    class_alias(DataSourceProviderInterface::class, \Sylius\Component\Grid\Data\DataSourceProviderInterface::class);
}
