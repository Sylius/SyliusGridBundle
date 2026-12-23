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
 * Same API as Sylius\Resource\FieldGuesser\GuessedFieldType, so both can be merged into a shared package later.
 *
 * @experimental
 */
enum GuessedFieldType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Float = 'float';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case DateTime = 'datetime';
    case Date = 'date';
    case Time = 'time';
    case Enum = 'enum';

    /** A single-valued association (many-to-one, one-to-one) */
    case Relation = 'relation';

    /** A collection-valued association (one-to-many, many-to-many) */
    case RelationCollection = 'relation_collection';

    /** An embedded object (e.g. a Doctrine embeddable) */
    case Embedded = 'embedded';
}

if (!class_exists(\Sylius\Component\Grid\FieldGuesser\GuessedFieldType::class, false) && !enum_exists(\Sylius\Component\Grid\FieldGuesser\GuessedFieldType::class, false)) {
    class_alias(GuessedFieldType::class, \Sylius\Component\Grid\FieldGuesser\GuessedFieldType::class);
}
