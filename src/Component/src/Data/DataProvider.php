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

namespace Sylius\Grid\Data;

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Filtering\FiltersApplicatorInterface;
use Sylius\Grid\Parameters;
use Sylius\Grid\Sorting\SorterInterface;

final class DataProvider implements DataProviderInterface
{
    private DataSourceProviderInterface $dataSourceProvider;

    private FiltersApplicatorInterface $filtersApplicator;

    private SorterInterface $sorter;

    public function __construct(
        DataSourceProviderInterface $dataSourceProvider,
        FiltersApplicatorInterface $filtersApplicator,
        SorterInterface $sorter,
    ) {
        $this->dataSourceProvider = $dataSourceProvider;
        $this->filtersApplicator = $filtersApplicator;
        $this->sorter = $sorter;
    }

    public function getData(Grid $grid, Parameters $parameters)
    {
        $dataSource = $this->dataSourceProvider->getDataSource($grid, $parameters);

        $this->filtersApplicator->apply($dataSource, $grid, $parameters);
        $this->sorter->sort($dataSource, $grid, $parameters);

        return $dataSource->getData($parameters);
    }
}

if (!class_exists(\Sylius\Component\Grid\Data\DataProvider::class, false)) {
    class_alias(DataProvider::class, \Sylius\Component\Grid\Data\DataProvider::class);
}
