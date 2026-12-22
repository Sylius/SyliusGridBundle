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

use Sylius\Component\Grid\Definition\Grid;

/**
 * The filters of a grid as inputs for a terminal, and the criteria their values make.
 *
 * @experimental
 */
interface GridFiltersInterface
{
    /**
     * The criteria of the filters with a default value, the ones the grid applies when none are given.
     *
     * @return array<string, mixed>
     */
    public function getDefaultCriteria(Grid $grid): array;

    /**
     * The inputs of the enabled filters, filled with these criteria.
     *
     * @param array<string, mixed> $criteria
     *
     * @return list<FormInput>
     */
    public function getInputs(Grid $grid, array $criteria): array;

    /**
     * The criteria made of the values of the inputs, without the empty ones.
     *
     * @param list<FormInput> $inputs
     * @param array<string, string|list<string>> $values the value of each input by key, the value of the input itself when missing
     *
     * @return array<string, mixed>
     */
    public function toCriteria(array $inputs, array $values): array;
}
