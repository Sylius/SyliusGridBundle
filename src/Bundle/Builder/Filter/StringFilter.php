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

namespace Sylius\Bundle\GridBundle\Builder\Filter;

\trigger_deprecation('sylius/grid-bundle', '1.17', '"%s" is deprecated, use "%s" instead.', StringFilter::class, \Sylius\Component\Grid\Builder\Filter\StringFilter::class);

class_exists(\Sylius\Component\Grid\Builder\Filter\StringFilter::class);

if (false) {
    final class StringFilter extends \Sylius\Component\Grid\Builder\Filter\StringFilter
    {
    }
}
