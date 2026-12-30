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

final class DateTimeField
{
    public static function create(string $name, string $format = 'Y-m-d H:i:s', ?string $timezone = null): FieldInterface
    {
        $options = ['format' => $format];

        if (null !== $timezone) {
            $options['timezone'] = $timezone;
        }

        return Field::create($name, 'datetime')
            ->withOptions($options)
        ;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Field\DateTimeField::class, false)) {
    class_alias(DateTimeField::class, \Sylius\Bundle\GridBundle\Builder\Field\DateTimeField::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Field\DateTimeField::class, false)) {
    class_alias(DateTimeField::class, \Sylius\Component\Grid\Builder\Field\DateTimeField::class);
}
