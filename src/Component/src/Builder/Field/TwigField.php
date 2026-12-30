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

final class TwigField
{
    public static function create(string $name, string $template): FieldInterface
    {
        return Field::create($name, 'twig')
            ->withOptions(['template' => $template])
        ;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Field\TwigField::class, false)) {
    class_alias(TwigField::class, \Sylius\Bundle\GridBundle\Builder\Field\TwigField::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Field\TwigField::class, false)) {
    class_alias(TwigField::class, \Sylius\Component\Grid\Builder\Field\TwigField::class);
}
