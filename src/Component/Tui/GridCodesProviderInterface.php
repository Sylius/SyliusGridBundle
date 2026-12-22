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
 * The codes of the grids listed in the terminal: decorate it to hide or add some.
 *
 * @experimental
 */
interface GridCodesProviderInterface
{
    /**
     * @return list<string>
     */
    public function getCodes(): array;
}
