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

namespace Sylius\Grid\Filtering;

use Sylius\Grid\Data\DataSourceInterface;

interface FilterInterface
{
    /**
     * @param mixed $data
     * @param array<string, mixed> $options
     */
    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void;
}

if (!class_exists(\Sylius\Component\Grid\Filtering\FilterInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Filtering\FilterInterface::class, false)) {
    class_alias(FilterInterface::class, \Sylius\Component\Grid\Filtering\FilterInterface::class);
}
