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

namespace Sylius\Grid;

/**
 * @experimental
 */
interface GridInterface
{
    public function getName(): string;
}

if (!class_exists(\Sylius\Component\Grid\GridInterface::class, false) && !interface_exists(\Sylius\Component\Grid\GridInterface::class, false)) {
    class_alias(GridInterface::class, \Sylius\Component\Grid\GridInterface::class);
}
