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

namespace Sylius\Grid\Symfony\Command;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'sylius:make:grid|make:grid')]
final class StubMakeGrid extends StubCommand
{
}

if (!class_exists(\Sylius\Bundle\GridBundle\Command\StubMakeGrid::class, false)) {
    class_alias(StubMakeGrid::class, \Sylius\Bundle\GridBundle\Command\StubMakeGrid::class);
}
