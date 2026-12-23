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

namespace Sylius\Grid\Filter;

use Sylius\Grid\Data\DataSourceInterface;
use Sylius\Grid\Filtering\FilterInterface;

final class EntityFilter implements FilterInterface
{
    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        if (empty($data)) {
            return;
        }

        $values = is_array($data) ? $data : [$data];
        /** @var string[] $fields */
        $fields = $options['fields'] ?? [$name];

        $expressionBuilder = $dataSource->getExpressionBuilder();

        $expressions = [];
        foreach ($fields as $field) {
            foreach ($values as $value) {
                $expressions[] = $expressionBuilder->equals($field, $value);
            }
        }

        $dataSource->restrict($expressionBuilder->orX(...$expressions));
    }
}

if (!class_exists(\Sylius\Component\Grid\Filter\EntityFilter::class, false)) {
    class_alias(EntityFilter::class, \Sylius\Component\Grid\Filter\EntityFilter::class);
}
