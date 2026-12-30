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
use Symfony\Component\DependencyInjection\ServiceLocator;

final class GridRegistry implements GridRegistryInterface
{
    public function __construct(
        /** @var ServiceLocator<LegacyGridInterface|GridInterface> */
        private readonly ServiceLocator $gridLocator,
    ) {
    }

    public function getGrid(string $code): LegacyGridInterface|GridInterface|null
    {
        return $this->gridLocator->has($code) ? $this->gridLocator->get($code) : null;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Registry\GridRegistry::class, false)) {
    class_alias(GridRegistry::class, \Sylius\Bundle\GridBundle\Registry\GridRegistry::class);
}
