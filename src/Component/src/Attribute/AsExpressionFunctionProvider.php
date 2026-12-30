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
 * Registers an expression function provider (ExpressionFunctionProviderInterface) for the grid expressions.
 *
 * @experimental
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsExpressionFunctionProvider
{
    public const SERVICE_TAG = 'sylius.grid.expression_function_provider';
}

if (!class_exists(\Sylius\Component\Grid\Attribute\AsExpressionFunctionProvider::class, false)) {
    class_alias(AsExpressionFunctionProvider::class, \Sylius\Component\Grid\Attribute\AsExpressionFunctionProvider::class);
}
