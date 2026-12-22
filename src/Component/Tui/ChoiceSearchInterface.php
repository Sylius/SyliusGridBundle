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

use Symfony\Component\Form\FormView;

/**
 * Finds the choices of a field as they are typed, for the fields with too many of them to list.
 *
 * @experimental
 */
interface ChoiceSearchInterface
{
    /**
     * The search of the choices of the field, null when its choices are not searched.
     *
     * @return (\Closure(string): list<array{label: string, value: string}>)|null
     */
    public function forView(FormView $view): ?\Closure;
}
