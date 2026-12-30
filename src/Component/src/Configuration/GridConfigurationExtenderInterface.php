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

interface GridConfigurationExtenderInterface
{
    /**
     * @param array<string, mixed> $gridConfiguration
     * @param array<string, mixed> $parentGridConfiguration
     *
     * @return array<string, mixed>
     */
    public function extends(array $gridConfiguration, array $parentGridConfiguration): array;
}

if (!class_exists(\Sylius\Component\Grid\Configuration\GridConfigurationExtenderInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Configuration\GridConfigurationExtenderInterface::class, false)) {
    class_alias(GridConfigurationExtenderInterface::class, \Sylius\Component\Grid\Configuration\GridConfigurationExtenderInterface::class);
}
