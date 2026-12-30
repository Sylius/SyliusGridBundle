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

namespace Sylius\Grid\Configuration;

interface GridConfigurationRemovalsHandlerInterface
{
    /**
     * @param array<string, mixed> $gridConfiguration
     *
     * @return array<string, mixed>
     */
    public function handle(array $gridConfiguration): array;
}

if (!class_exists(\Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface::class, false)) {
    class_alias(GridConfigurationRemovalsHandlerInterface::class, \Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface::class);
}
