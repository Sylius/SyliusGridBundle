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

namespace Sylius\Grid\Filtering;

use Sylius\Grid\Definition\Filter;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class FiltersCriteriaResolver implements FiltersCriteriaResolverInterface
{
    public function hasCriteria(Grid $grid, Parameters $parameters): bool
    {
        return $parameters->has('criteria') || !empty($this->getFiltersDefaultCriteria($grid->getFilters()));
    }

    public function getCriteria(Grid $grid, Parameters $parameters): array
    {
        $defaultCriteria = array_map(
            function (Filter $filter) {
                return $filter->getCriteria();
            },
            $this->getFiltersDefaultCriteria($grid->getFilters()),
        );

        $criteria = $parameters->get('criteria', $defaultCriteria);
        if (!is_array($criteria)) {
            throw new BadRequestHttpException('The "criteria" parameter must be an array.');
        }

        /** @var array<string, mixed> $criteria */
        return $criteria;
    }

    /**
     * @param Filter[] $filters
     *
     * @return Filter[]
     */
    private function getFiltersDefaultCriteria(array $filters): array
    {
        return array_filter($filters, function (Filter $filter) {
            return null !== $filter->getCriteria();
        });
    }
}

if (!class_exists(\Sylius\Component\Grid\Filtering\FiltersCriteriaResolver::class, false)) {
    class_alias(FiltersCriteriaResolver::class, \Sylius\Component\Grid\Filtering\FiltersCriteriaResolver::class);
}
