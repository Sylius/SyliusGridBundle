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

final class SelectFilter
{
    /**
     * @param mixed[] $choices
     */
    public static function create(string $name, array $choices, ?bool $multiple = null, ?string $field = null): FilterInterface
    {
        $filter = Filter::create($name, 'select');

        $filter->setFormOptions(['choices' => $choices]);

        if (null !== $field) {
            $filter->setOptions(['field' => $field]);
        }

        if (null !== $multiple) {
            $filter->addFormOption('multiple', $multiple);
        }

        return $filter;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Filter\SelectFilter::class, false)) {
    class_alias(SelectFilter::class, \Sylius\Bundle\GridBundle\Builder\Filter\SelectFilter::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Filter\SelectFilter::class, false)) {
    class_alias(SelectFilter::class, \Sylius\Component\Grid\Builder\Filter\SelectFilter::class);
}
