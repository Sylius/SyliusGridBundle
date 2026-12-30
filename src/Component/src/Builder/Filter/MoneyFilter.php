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

use Sylius\Grid\Filter\MoneyFilter as GridMoneyFilter;

final class MoneyFilter
{
    public static function create(string $name, string $currencyCode, ?int $scale = null): FilterInterface
    {
        $filter = Filter::create($name, 'money');

        $scale = $scale ?? GridMoneyFilter::DEFAULT_SCALE;

        $filter->setFormOptions(['scale' => $scale]);
        $filter->setOptions([
            'currency_field' => $currencyCode,
            'scale' => $scale,
        ]);

        return $filter;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Filter\MoneyFilter::class, false)) {
    class_alias(MoneyFilter::class, \Sylius\Bundle\GridBundle\Builder\Filter\MoneyFilter::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Filter\MoneyFilter::class, false)) {
    class_alias(MoneyFilter::class, \Sylius\Component\Grid\Builder\Filter\MoneyFilter::class);
}
