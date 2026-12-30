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
 * Guesses the fields of a class from its persistence metadata,
 * so default forms, grids or show pages can be built from them.
 *
 * Same API as Sylius\Resource\FieldGuesser\FieldGuesserInterface, so both can be merged into a shared package later.
 *
 * @experimental
 */
interface FieldGuesserInterface
{
    public function supports(string $class): bool;

    /**
     * @param class-string $class
     *
     * @return list<GuessedField>
     */
    public function guess(string $class): array;
}

if (!class_exists(\Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface::class, false) && !interface_exists(\Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface::class, false)) {
    class_alias(FieldGuesserInterface::class, \Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface::class);
}
