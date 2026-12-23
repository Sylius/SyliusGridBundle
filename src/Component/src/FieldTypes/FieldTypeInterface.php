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

namespace Sylius\Grid\FieldTypes;

use Sylius\Grid\Definition\Field;
use Symfony\Component\OptionsResolver\OptionsResolver;

interface FieldTypeInterface
{
    /**
     * Return a HTML representation of the $field using the given $data and
     * $options.
     *
     * @param array<string, mixed> $options
     *
     * @return string
     */
    public function render(Field $field, mixed $data, array $options);

    /**
     * Configure options for this field type.
     */
    public function configureOptions(OptionsResolver $resolver): void;
}

if (!class_exists(\Sylius\Component\Grid\FieldTypes\FieldTypeInterface::class, false) && !interface_exists(\Sylius\Component\Grid\FieldTypes\FieldTypeInterface::class, false)) {
    class_alias(FieldTypeInterface::class, \Sylius\Component\Grid\FieldTypes\FieldTypeInterface::class);
}
