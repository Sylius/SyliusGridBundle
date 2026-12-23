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

namespace Sylius\Grid\Filtering;

interface ConfigurableFilterInterface extends FilterInterface, TypeAwareFilterInterface, FormTypeAwareFilterInterface
{
}

if (!class_exists(\Sylius\Component\Grid\Filtering\ConfigurableFilterInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Filtering\ConfigurableFilterInterface::class, false)) {
    class_alias(ConfigurableFilterInterface::class, \Sylius\Component\Grid\Filtering\ConfigurableFilterInterface::class);
}
