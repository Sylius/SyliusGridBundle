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

final class EnumField
{
    public static function create(string $name): FieldInterface
    {
        return Field::create($name, 'enum');
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Field\EnumField::class, false)) {
    class_alias(EnumField::class, \Sylius\Bundle\GridBundle\Builder\Field\EnumField::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Field\EnumField::class, false)) {
    class_alias(EnumField::class, \Sylius\Component\Grid\Builder\Field\EnumField::class);
}
