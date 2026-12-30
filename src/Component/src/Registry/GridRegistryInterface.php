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

namespace Sylius\Grid\Registry;

use Sylius\Bundle\GridBundle\Grid\GridInterface as LegacyGridInterface;
use Sylius\Grid\GridInterface;

interface GridRegistryInterface
{
    public function getGrid(string $code): LegacyGridInterface|GridInterface|null;
}

if (!class_exists(\Sylius\Bundle\GridBundle\Registry\GridRegistryInterface::class, false) && !interface_exists(\Sylius\Bundle\GridBundle\Registry\GridRegistryInterface::class, false)) {
    class_alias(GridRegistryInterface::class, \Sylius\Bundle\GridBundle\Registry\GridRegistryInterface::class);
}
