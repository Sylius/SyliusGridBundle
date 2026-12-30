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

namespace Sylius\Grid\Filtering;

interface FormTypeAwareFilterInterface
{
    public static function getFormType(): string;
}

if (!class_exists(\Sylius\Component\Grid\Filtering\FormTypeAwareFilterInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Filtering\FormTypeAwareFilterInterface::class, false)) {
    class_alias(FormTypeAwareFilterInterface::class, \Sylius\Component\Grid\Filtering\FormTypeAwareFilterInterface::class);
}
