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

namespace Sylius\Grid\DefaultGrid;

/**
 * Resolves the actions of the default grid of a resource, e.g. from the operations it declares.
 *
 * @experimental
 */
interface DefaultGridActionsResolverInterface
{
    /**
     * @param class-string $resourceClass
     *
     * @return list<string>|null The actions (see DefaultGridBuilder::ACTIONS), or null to use the configured ones
     */
    public function resolve(string $resourceClass): ?array;
}

if (!class_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridActionsResolverInterface::class, false) && !interface_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridActionsResolverInterface::class, false)) {
    class_alias(DefaultGridActionsResolverInterface::class, \Sylius\Component\Grid\DefaultGrid\DefaultGridActionsResolverInterface::class);
}
