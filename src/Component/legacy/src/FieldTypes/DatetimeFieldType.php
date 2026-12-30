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

namespace Sylius\Component\Grid\FieldTypes;

class_exists(\Sylius\Grid\FieldTypes\DatetimeFieldType::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\FieldTypes\DatetimeFieldType" instead. */
    final class DatetimeFieldType extends \Sylius\Grid\FieldTypes\DatetimeFieldType
    {
    }
}
