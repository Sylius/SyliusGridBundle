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
 * Loads the pages of the grids as plain text, and the filters to narrow them.
 *
 * @experimental
 */
interface GridPageLoaderInterface
{
    /**
     * The codes of the grids, configured or defined as services.
     *
     * @return list<string>
     */
    public function getGridCodes(): array;

    /**
     * The inputs of the filters of a grid, filled with these criteria (or the default ones of the grid when null).
     *
     * @param array<string, mixed>|null $criteria
     *
     * @return list<FormInput>
     */
    public function getFilterInputs(string $code, ?array $criteria = null): array;

    /**
     * The criteria made of the values of the inputs of the filters, without the empty ones.
     *
     * @param list<FormInput> $inputs
     * @param array<string, string|list<string>> $values the value of each input by key
     *
     * @return array<string, mixed>
     */
    public function toCriteria(array $inputs, array $values): array;

    /**
     * @param array<string, string>|null $sorting the direction by field name, the default sorting of the grid when null
     * @param array<string, mixed>|null $criteria the criteria of the filters, as the HTML grid sends them; the default ones of the grid when null
     */
    public function load(string $code, int $page = 1, ?int $limit = null, ?array $sorting = null, ?array $criteria = null): GridPage;
}
