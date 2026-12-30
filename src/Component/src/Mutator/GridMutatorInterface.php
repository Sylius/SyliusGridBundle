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

namespace Sylius\Grid\Mutator;

use Sylius\Grid\Builder\GridBuilderInterface;

interface GridMutatorInterface
{
    public function __invoke(GridBuilderInterface $gridBuilder): void;
}

if (!class_exists(\Sylius\Component\Grid\Mutator\GridMutatorInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Mutator\GridMutatorInterface::class, false)) {
    class_alias(GridMutatorInterface::class, \Sylius\Component\Grid\Mutator\GridMutatorInterface::class);
}
