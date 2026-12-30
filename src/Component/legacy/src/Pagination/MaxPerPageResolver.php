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

namespace Sylius\Component\Grid\Pagination;

class_exists(\Sylius\Grid\Pagination\MaxPerPageResolver::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Pagination\MaxPerPageResolver" instead. */
    final class MaxPerPageResolver extends \Sylius\Grid\Pagination\MaxPerPageResolver
    {
    }
}
