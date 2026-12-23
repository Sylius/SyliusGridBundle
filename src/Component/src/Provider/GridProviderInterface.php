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

namespace Sylius\Grid\Provider;

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Exception\UndefinedGridException;

interface GridProviderInterface
{
    /**
     * @throws UndefinedGridException
     */
    public function get(string $code): Grid;
}

if (!class_exists(\Sylius\Component\Grid\Provider\GridProviderInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Provider\GridProviderInterface::class, false)) {
    class_alias(GridProviderInterface::class, \Sylius\Component\Grid\Provider\GridProviderInterface::class);
}
