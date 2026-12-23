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
 * Same API as Sylius\Resource\FieldGuesser\GuessedField, so both can be merged into a shared package later.
 *
 * @experimental
 */
final class GuessedField
{
    /**
     * @param class-string<\UnitEnum>|null $enumClass for enum fields
     * @param class-string|null $targetClass for relations and embedded objects
     * @param bool $inverseSide true for relations that are not persisted from this side (e.g. one-to-many, "mappedBy" side)
     * @param list<GuessedField> $fields the fields of an embedded object
     */
    public function __construct(
        public readonly string $name,
        public readonly GuessedFieldType $type,
        public readonly bool $nullable = false,
        public readonly ?string $enumClass = null,
        public readonly ?string $targetClass = null,
        public readonly bool $inverseSide = false,
        public readonly array $fields = [],
    ) {
    }
}

if (!class_exists(\Sylius\Component\Grid\FieldGuesser\GuessedField::class, false)) {
    class_alias(GuessedField::class, \Sylius\Component\Grid\FieldGuesser\GuessedField::class);
}
