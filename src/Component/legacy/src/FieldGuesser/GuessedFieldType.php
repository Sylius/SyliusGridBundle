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

namespace Sylius\Component\Grid\FieldGuesser;

enum_exists(\Sylius\Grid\FieldGuesser\GuessedFieldType::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\FieldGuesser\GuessedFieldType" instead. */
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
        case Relation = 'relation';
        case RelationCollection = 'relation_collection';
        case Embedded = 'embedded';
    }
}
