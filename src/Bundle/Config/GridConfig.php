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

namespace Sylius\Bundle\GridBundle\Config;

class_exists(\Sylius\Grid\Symfony\Config\GridConfig::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Symfony\Config\GridConfig" instead. */
    final class GridConfig extends \Sylius\Grid\Symfony\Config\GridConfig
    {
    }
}
