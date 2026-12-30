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

namespace Sylius\Grid\FieldGuesser;

/**
 * Delegates to the first guesser supporting the class.
 *
 * Same API as Sylius\Resource\FieldGuesser\ChainFieldGuesser, so both can be merged into a shared package later.
 *
 * @experimental
 */
final class ChainFieldGuesser implements FieldGuesserInterface
{
    /** @param iterable<FieldGuesserInterface> $fieldGuessers */
    public function __construct(private readonly iterable $fieldGuessers)
    {
    }

    public function supports(string $class): bool
    {
        return null !== $this->getFieldGuesser($class);
    }

    public function guess(string $class): array
    {
        return $this->getFieldGuesser($class)?->guess($class) ?? [];
    }

    private function getFieldGuesser(string $class): ?FieldGuesserInterface
    {
        foreach ($this->fieldGuessers as $fieldGuesser) {
            if ($fieldGuesser->supports($class)) {
                return $fieldGuesser;
            }
        }

        return null;
    }
}

if (!class_exists(\Sylius\Component\Grid\FieldGuesser\ChainFieldGuesser::class, false)) {
    class_alias(ChainFieldGuesser::class, \Sylius\Component\Grid\FieldGuesser\ChainFieldGuesser::class);
}
