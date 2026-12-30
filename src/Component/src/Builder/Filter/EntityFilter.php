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

final class EntityFilter
{
    /**
     * @param string[]|null $fields
     */
    public static function create(string $name, string $resourceClass, ?bool $multiple = null, ?array $fields = null): FilterInterface
    {
        $filter = Filter::create($name, 'entity');

        $filter->setFormOptions(['class' => $resourceClass]);

        if (null !== $fields) {
            $filter->setOptions(['fields' => $fields]);
        }

        if (null !== $multiple) {
            $filter->addFormOption('multiple', $multiple);
        }

        return $filter;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Filter\EntityFilter::class, false)) {
    class_alias(EntityFilter::class, \Sylius\Bundle\GridBundle\Builder\Filter\EntityFilter::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Filter\EntityFilter::class, false)) {
    class_alias(EntityFilter::class, \Sylius\Component\Grid\Builder\Filter\EntityFilter::class);
}
