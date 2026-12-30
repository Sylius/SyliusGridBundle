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

namespace Sylius\Grid\ExpressionLanguage;

/**
 * @experimental
 */
interface VariablesCollectionInterface
{
    /** @return array<string, mixed> */
    public function getCollection(): array;
}

if (!class_exists(\Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionInterface::class, false) && !interface_exists(\Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionInterface::class, false)) {
    class_alias(VariablesCollectionInterface::class, \Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionInterface::class);
}
