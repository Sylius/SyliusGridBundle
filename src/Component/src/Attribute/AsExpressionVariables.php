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

namespace Sylius\Grid\Attribute;

/**
 * Registers variables (VariablesCollectionInterface) available in all the grid expressions.
 *
 * @experimental
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsExpressionVariables
{
    public const SERVICE_TAG = 'sylius.grid.expression_variables';
}

if (!class_exists(\Sylius\Component\Grid\Attribute\AsExpressionVariables::class, false)) {
    class_alias(AsExpressionVariables::class, \Sylius\Component\Grid\Attribute\AsExpressionVariables::class);
}
