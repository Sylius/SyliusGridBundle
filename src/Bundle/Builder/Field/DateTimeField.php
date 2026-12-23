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

namespace Sylius\Bundle\GridBundle\Builder\Field;

class_exists(\Sylius\Component\Grid\Builder\Field\DateTimeField::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Component\Grid\Builder\Field\DateTimeField" instead. */
    final class DateTimeField extends \Sylius\Component\Grid\Builder\Field\DateTimeField
    {
    }
}
