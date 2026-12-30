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

namespace Sylius\Grid\Sorting;

use Sylius\Grid\Data\DataSourceInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;
use Sylius\Grid\Validation\FieldValidator;
use Sylius\Grid\Validation\FieldValidatorInterface;
use Sylius\Grid\Validation\SortingParametersValidator;
use Sylius\Grid\Validation\SortingParametersValidatorInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Sorter implements SorterInterface
{
    private SortingParametersValidatorInterface $sortingValidator;

    private FieldValidatorInterface $fieldValidator;

    public function __construct(?SortingParametersValidatorInterface $sortingValidator = null, ?FieldValidatorInterface $fieldValidator = null)
    {
        $this->sortingValidator = $sortingValidator ?? new SortingParametersValidator();
        $this->fieldValidator = $fieldValidator ?? new FieldValidator();
    }

    public function sort(DataSourceInterface $dataSource, Grid $grid, Parameters $parameters): void
    {
        $enabledFields = $grid->getFields();

        $expressionBuilder = $dataSource->getExpressionBuilder();

        $sorting = $parameters->get('sorting', $grid->getSorting());
        if (!is_array($sorting)) {
            throw new BadRequestHttpException('The "sorting" parameter must be an array.');
        }

        /** @var array<string, string> $sorting */
        $this->sortingValidator->validateSortingParameters($sorting, $enabledFields);

        foreach ($sorting as $field => $order) {
            $this->fieldValidator->validateFieldName($field, $enabledFields);
            $gridField = $grid->getField($field);
            $property = $gridField->getSortable();

            if (null !== $property) {
                $expressionBuilder->addOrderBy($property, $order);
            }
        }
    }
}

if (!class_exists(\Sylius\Component\Grid\Sorting\Sorter::class, false)) {
    class_alias(Sorter::class, \Sylius\Component\Grid\Sorting\Sorter::class);
}
