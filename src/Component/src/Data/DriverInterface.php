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

use Sylius\Grid\Parameters;

interface DriverInterface
{
    /**
     * @param array<string, mixed> $configuration
     */
    public function getDataSource(array $configuration, Parameters $parameters): DataSourceInterface;
}

if (!class_exists(\Sylius\Component\Grid\Data\DriverInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Data\DriverInterface::class, false)) {
    class_alias(DriverInterface::class, \Sylius\Component\Grid\Data\DriverInterface::class);
}
