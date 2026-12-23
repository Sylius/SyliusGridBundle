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

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

interface FiltersCriteriaResolverInterface
{
    public function hasCriteria(Grid $grid, Parameters $parameters): bool;

    /**
     * @return array<string, mixed>
     */
    public function getCriteria(Grid $grid, Parameters $parameters): array;
}

if (!class_exists(\Sylius\Component\Grid\Filtering\FiltersCriteriaResolverInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Filtering\FiltersCriteriaResolverInterface::class, false)) {
    class_alias(FiltersCriteriaResolverInterface::class, \Sylius\Component\Grid\Filtering\FiltersCriteriaResolverInterface::class);
}
