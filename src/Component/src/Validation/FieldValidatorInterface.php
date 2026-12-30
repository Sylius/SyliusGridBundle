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

namespace Sylius\Grid\Validation;

use Sylius\Grid\Definition\Field;

interface FieldValidatorInterface
{
    /**
     * @param array<string, Field> $enabledFields
     */
    public function validateFieldName(string $fieldName, array $enabledFields): void;
}

if (!class_exists(\Sylius\Component\Grid\Validation\FieldValidatorInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Validation\FieldValidatorInterface::class, false)) {
    class_alias(FieldValidatorInterface::class, \Sylius\Component\Grid\Validation\FieldValidatorInterface::class);
}
