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

use Sylius\Component\Registry\ServiceRegistryInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

final class DataSourceProvider implements DataSourceProviderInterface
{
    private ServiceRegistryInterface $driversRegistry;

    public function __construct(ServiceRegistryInterface $driversRegistry)
    {
        $this->driversRegistry = $driversRegistry;
    }

    public function getDataSource(Grid $grid, Parameters $parameters): DataSourceInterface
    {
        $driverName = $grid->getDriver();

        if (!$this->driversRegistry->has($driverName)) {
            throw new UnsupportedDriverException($driverName);
        }

        /** @var DriverInterface $driver */
        $driver = $this->driversRegistry->get($driverName);

        return $driver->getDataSource($grid->getDriverConfiguration(), $parameters);
    }
}

if (!class_exists(\Sylius\Component\Grid\Data\DataSourceProvider::class, false)) {
    class_alias(DataSourceProvider::class, \Sylius\Component\Grid\Data\DataSourceProvider::class);
}
