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

namespace Sylius\Bundle\GridBundle\Tui;

use Doctrine\Persistence\ManagerRegistry;
use Sylius\Component\Grid\Tui\DataRefresherInterface;

/**
 * Clears the Doctrine managers: they give back the objects they already loaded as they were, whatever the query reads.
 *
 * Optional: without Doctrine, nothing is kept.
 *
 * @experimental
 */
final class DoctrineDataRefresher implements DataRefresherInterface
{
    public function __construct(
        private readonly ?ManagerRegistry $managerRegistry = null,
    ) {
    }

    public function refresh(): void
    {
        foreach ($this->managerRegistry?->getManagers() ?? [] as $manager) {
            $manager->clear();
        }
    }
}
