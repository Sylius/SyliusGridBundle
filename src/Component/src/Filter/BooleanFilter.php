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

final class BooleanFilter implements FilterInterface
{
    public const TRUE = 'true';

    public const FALSE = 'false';

    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        if (empty($data)) {
            return;
        }

        /** @var string $field */
        $field = $options['field'] ?? $name;

        $data = self::TRUE === $data;

        $dataSource->restrict($dataSource->getExpressionBuilder()->equals($field, $data));
    }
}

if (!class_exists(\Sylius\Component\Grid\Filter\BooleanFilter::class, false)) {
    class_alias(BooleanFilter::class, \Sylius\Component\Grid\Filter\BooleanFilter::class);
}
