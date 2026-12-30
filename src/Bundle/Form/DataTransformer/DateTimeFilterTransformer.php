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

namespace Sylius\Bundle\GridBundle\Form\DataTransformer;

class_exists(\Sylius\Grid\Symfony\Form\DataTransformer\DateTimeFilterTransformer::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Symfony\Form\DataTransformer\DateTimeFilterTransformer" instead. */
    final class DateTimeFilterTransformer extends \Sylius\Grid\Symfony\Form\DataTransformer\DateTimeFilterTransformer
    {
    }
}
