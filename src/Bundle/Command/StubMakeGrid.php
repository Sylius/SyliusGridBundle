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

namespace Sylius\Bundle\GridBundle\Command;

class_exists(\Sylius\Grid\Symfony\Command\StubMakeGrid::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Symfony\Command\StubMakeGrid" instead. */
    final class StubMakeGrid extends \Sylius\Grid\Symfony\Command\StubMakeGrid
    {
    }
}
