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

use Webmozart\Assert\Assert;

/**
 * @experimental
 */
final class VariablesCollectionAggregate implements VariablesCollectionInterface
{
    /** @param iterable<VariablesCollectionInterface> $variablesCollections */
    public function __construct(private readonly iterable $variablesCollections = [])
    {
        Assert::allIsInstanceOf($this->variablesCollections, VariablesCollectionInterface::class);
    }

    public function getCollection(): array
    {
        $collections = [];
        foreach ($this->variablesCollections as $variablesCollection) {
            $collections[] = $variablesCollection->getCollection();
        }

        return array_merge(...$collections);
    }
}

if (!class_exists(\Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionAggregate::class, false)) {
    class_alias(VariablesCollectionAggregate::class, \Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionAggregate::class);
}
