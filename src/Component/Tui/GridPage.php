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

namespace Sylius\Component\Grid\Tui;

/**
 * A page of a grid as plain text: its columns, its rows and where it stands in the pagination.
 *
 * @experimental
 *
 * @phpstan-type Column array{name: string, label: string, sortable: bool}
 */
final class GridPage
{
    /**
     * @param list<Column> $columns
     * @param list<list<string>> $rows the text of each cell, in the order of the columns
     * @param array<int, array<int, string>> $cellErrors the error of a cell that could not be rendered, by row and column
     * @param list<int> $limits
     * @param array<string, string> $sorting the direction by field name
     * @param list<mixed> $items the object (or array) of each row, as the driver of the grid returned it
     * @param array<string, mixed> $criteria the criteria of the filters the page is loaded with
     * @param bool $filterable whether the grid has filters
     */
    public function __construct(
        public readonly string $code,
        public readonly string $driver,
        public readonly array $columns = [],
        public readonly array $rows = [],
        public readonly array $cellErrors = [],
        public readonly int $page = 1,
        public readonly int $pages = 1,
        public readonly int $total = 0,
        public readonly int $limit = 10,
        public readonly array $limits = [],
        public readonly array $sorting = [],
        public readonly ?string $error = null,
        public readonly array $items = [],
        public readonly array $criteria = [],
        public readonly bool $filterable = false,
    ) {
    }

    public function getCellError(int $row, int $column): ?string
    {
        return $this->cellErrors[$row][$column] ?? null;
    }
}
