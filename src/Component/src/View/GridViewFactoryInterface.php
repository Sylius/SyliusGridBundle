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

namespace Sylius\Grid\View;

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Parameters;

interface GridViewFactoryInterface
{
    public function create(Grid $grid, Parameters $parameters): GridViewInterface;
}

if (!class_exists(\Sylius\Component\Grid\View\GridViewFactoryInterface::class, false) && !interface_exists(\Sylius\Component\Grid\View\GridViewFactoryInterface::class, false)) {
    class_alias(GridViewFactoryInterface::class, \Sylius\Component\Grid\View\GridViewFactoryInterface::class);
}
