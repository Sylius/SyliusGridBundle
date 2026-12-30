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

namespace Sylius\Grid\Tests\Unit\Sorting;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Grid\Data\DataSourceInterface;
use Sylius\Grid\Data\ExpressionBuilderInterface;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;
use Sylius\Grid\Sorting\Sorter;
use Sylius\Grid\Sorting\SorterInterface;
use Sylius\Grid\Validation\FieldValidatorInterface;
use Sylius\Grid\Validation\SortingParametersValidatorInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class SorterTest extends TestCase
{
    private Sorter $sorter;

    private SortingParametersValidatorInterface $sortingValidator;

    private FieldValidatorInterface $fieldValidator;

    protected function setUp(): void
    {
        $this->sortingValidator = $this->createMock(SortingParametersValidatorInterface::class);
        $this->fieldValidator = $this->createMock(FieldValidatorInterface::class);
        $this->sorter = new Sorter($this->sortingValidator, $this->fieldValidator);
    }

    public function testImplementsSorterInterface(): void
    {
        $this->assertInstanceOf(SorterInterface::class, $this->sorter);
    }

    public function testSortsDataSourceBasedOnGridDefinition(): void
    {
        $grid = $this->createMock(Grid::class);
        $field = $this->createMock(Field::class);
        $anotherField = $this->createMock(Field::class);
        $dataSource = $this->createMock(DataSourceInterface::class);
        $expressionBuilder = $this->createMock(ExpressionBuilderInterface::class);
        $parameters = new Parameters();

        $dataSource->method('getExpressionBuilder')->willReturn($expressionBuilder);

        $grid->method('getSorting')->willReturn(['name' => 'desc']);
        $grid->method('getFields')->willReturn(['name' => $field, 'code' => $anotherField]);

        $this->sortingValidator
            ->expects($this->once())
            ->method('validateSortingParameters')
            ->with(['name' => 'desc'], ['name' => $field, 'code' => $anotherField]);

        $this->fieldValidator
            ->expects($this->once())
            ->method('validateFieldName')
            ->with('name', ['name' => $field, 'code' => $anotherField]);

        $grid->method('hasField')->with('name')->willReturn(true);
        $grid->method('getField')->with('name')->willReturn($field);

        $field->method('isSortable')->willReturn(true);
        $field->method('getSortable')->willReturn('translation.name');

        $expressionBuilder
            ->expects($this->once())
            ->method('addOrderBy')
            ->with('translation.name', 'desc');

        $this->sorter->sort($dataSource, $grid, $parameters);
    }

    public function testSortsDataSourceBasedOnSortingParameter(): void
    {
        $grid = $this->createMock(Grid::class);
        $field = $this->createMock(Field::class);
        $anotherField = $this->createMock(Field::class);
        $dataSource = $this->createMock(DataSourceInterface::class);
        $expressionBuilder = $this->createMock(ExpressionBuilderInterface::class);
        $parameters = new Parameters(['sorting' => ['name' => 'asc']]);

        $dataSource->method('getExpressionBuilder')->willReturn($expressionBuilder);

        $grid->method('getSorting')->willReturn(['code' => 'asc']);
        $grid->method('getFields')->willReturn(['name' => $field, 'code' => $anotherField]);

        $this->sortingValidator
            ->expects($this->once())
            ->method('validateSortingParameters')
            ->with(['name' => 'asc'], ['name' => $field, 'code' => $anotherField]);

        $this->fieldValidator
            ->expects($this->once())
            ->method('validateFieldName')
            ->with('name', ['name' => $field, 'code' => $anotherField]);

        $grid->method('hasField')->with('name')->willReturn(true);
        $grid->method('getField')->with('name')->willReturn($field);

        $field->method('isSortable')->willReturn(true);
        $field->method('getSortable')->willReturn('translation.name');

        $expressionBuilder
            ->expects($this->once())
            ->method('addOrderBy')
            ->with('translation.name', 'asc');

        $this->sorter->sort($dataSource, $grid, $parameters);
    }

    #[DataProvider('nonArraySortingDataProvider')]
    public function testThrowsBadRequestWhenSortingParameterIsNotAnArray(mixed $sorting): void
    {
        $grid = $this->createMock(Grid::class);
        $dataSource = $this->createMock(DataSourceInterface::class);

        $grid->method('getSorting')->willReturn(['name' => 'asc']);
        $grid->method('getFields')->willReturn([]);

        $this->sortingValidator->expects($this->never())->method('validateSortingParameters');

        $this->expectException(BadRequestHttpException::class);

        $this->sorter->sort($dataSource, $grid, new Parameters(['sorting' => $sorting]));
    }

    public static function nonArraySortingDataProvider(): iterable
    {
        yield 'string' => ['x'];
        yield 'empty string' => [''];
        yield 'null' => [null];
    }
}
