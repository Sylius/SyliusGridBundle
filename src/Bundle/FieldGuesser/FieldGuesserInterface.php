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

namespace Sylius\Bundle\GridBundle\FieldGuesser;

/**
 * Guesses the displayable fields of a class (e.g. from its persistence metadata).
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
