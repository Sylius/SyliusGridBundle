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

final class ExistsFilter
{
    public static function create(string $name, ?string $field = null): FilterInterface
    {
        $filter = Filter::create($name, 'exists');

        if (null !== $field) {
            $filter->setOptions(['field' => $field]);
        }

        return $filter;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Filter\ExistsFilter::class, false)) {
    class_alias(ExistsFilter::class, \Sylius\Bundle\GridBundle\Builder\Filter\ExistsFilter::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Filter\ExistsFilter::class, false)) {
    class_alias(ExistsFilter::class, \Sylius\Component\Grid\Builder\Filter\ExistsFilter::class);
}
