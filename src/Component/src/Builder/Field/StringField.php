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

namespace Sylius\Grid\Builder\Field;

final class StringField
{
    public static function create(string $name): FieldInterface
    {
        return Field::create($name, 'string');
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Field\StringField::class, false)) {
    class_alias(StringField::class, \Sylius\Bundle\GridBundle\Builder\Field\StringField::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Field\StringField::class, false)) {
    class_alias(StringField::class, \Sylius\Component\Grid\Builder\Field\StringField::class);
}
