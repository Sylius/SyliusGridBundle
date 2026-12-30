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

use Sylius\Grid\Builder\GridBuilderInterface;

/**
 * Builds a grid with sensible defaults for a resource class, when no grid has been configured.
 *
 * @experimental
 */
interface DefaultGridBuilderInterface
{
    /**
     * @param class-string $resourceClass
     * @param array{
     *     actions?: list<string>,
     *     limits?: list<int>,
     *     boolean_template?: string|null,
     *     search_filter?: bool,
     * } $options
     */
    public function build(GridBuilderInterface $gridBuilder, string $resourceClass, array $options = []): void;
}

if (!class_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridBuilderInterface::class, false) && !interface_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridBuilderInterface::class, false)) {
    class_alias(DefaultGridBuilderInterface::class, \Sylius\Component\Grid\DefaultGrid\DefaultGridBuilderInterface::class);
}
