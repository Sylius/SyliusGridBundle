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

namespace Sylius\Grid\Pagination;

interface MaxPerPageResolverInterface
{
    /**
     * Resolves the number of items per page:
     * - without a (positive) requested limit, the first grid limit is used, or the fallback limit when the grid has none,
     * - a requested limit greater than the greatest grid limit is clamped to it,
     * - when the grid has no limits, a requested limit greater than the fallback limit (or the default one) is clamped to it.
     *
     * @param int[] $gridLimits
     */
    public function resolve(?int $requestedLimit, array $gridLimits = [], ?int $fallbackLimit = null): int;
}

if (!class_exists(\Sylius\Component\Grid\Pagination\MaxPerPageResolverInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Pagination\MaxPerPageResolverInterface::class, false)) {
    class_alias(MaxPerPageResolverInterface::class, \Sylius\Component\Grid\Pagination\MaxPerPageResolverInterface::class);
}
