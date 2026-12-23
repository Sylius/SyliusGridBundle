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

final class SelectFilter implements FilterInterface
{
    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        if (empty($data)) {
            return;
        }

        /** @var string $field */
        $field = $options['field'] ?? $name;

        if (is_array($data)) {
            $dataSource->restrict($dataSource->getExpressionBuilder()->in($field, $data));

            return;
        }

        $dataSource->restrict($dataSource->getExpressionBuilder()->equals($field, $data));
    }
}

if (!class_exists(\Sylius\Component\Grid\Filter\SelectFilter::class, false)) {
    class_alias(SelectFilter::class, \Sylius\Component\Grid\Filter\SelectFilter::class);
}
