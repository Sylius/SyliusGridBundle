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
 * Guesses how to display an object as text, e.g. as a choice label for a relation.
 *
 * Same API as Sylius\Resource\FieldGuesser\LabelPropertyGuesserInterface, so both can be merged into a shared package later.
 *
 * @experimental
 */
interface LabelPropertyGuesserInterface
{
    /**
     * @param class-string $class
     *
     * @return string|null the property path to display, or null when the object can be cast to string or has no readable label property
     */
    public function guess(string $class): ?string;
}

if (!class_exists(\Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesserInterface::class, false) && !interface_exists(\Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesserInterface::class, false)) {
    class_alias(LabelPropertyGuesserInterface::class, \Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesserInterface::class);
}
