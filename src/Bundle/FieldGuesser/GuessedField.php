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
 * @experimental
 */
final class GuessedField
{
    /**
     * @param class-string<\UnitEnum>|null $enumClass
     */
    public function __construct(
        public readonly string $name,
        public readonly GuessedFieldType $type,
        public readonly ?string $enumClass = null,
    ) {
    }
}
