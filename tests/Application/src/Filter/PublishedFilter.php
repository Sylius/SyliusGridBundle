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

namespace App\Filter;

use App\Entity\Book;
use Sylius\Component\Grid\Attribute\AsFilter;
use Sylius\Component\Grid\Data\DataSourceInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

/** A filter rendered as a checkbox: only the published books when it is checked. */
#[AsFilter(formType: CheckboxType::class)]
final class PublishedFilter implements FilterInterface
{
    public function apply(DataSourceInterface $dataSource, string $name, $data, array $options): void
    {
        if (null === $data || '' === $data || false === $data) {
            return;
        }

        $dataSource->restrict($dataSource->getExpressionBuilder()->equals('state', Book::STATE_PUBLISHED));
    }
}
