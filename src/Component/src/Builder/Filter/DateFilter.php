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

namespace Sylius\Grid\Builder\Filter;

final class DateFilter
{
    public static function create(string $name): FilterInterface
    {
        return Filter::create($name, 'date');
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Filter\DateFilter::class, false)) {
    class_alias(DateFilter::class, \Sylius\Bundle\GridBundle\Builder\Filter\DateFilter::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Filter\DateFilter::class, false)) {
    class_alias(DateFilter::class, \Sylius\Component\Grid\Builder\Filter\DateFilter::class);
}
