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

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class StubCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        (new SymfonyStyle($input, $output))
            ->error(
                \sprintf("To run command you need the \"%s\" which is currently not installed.\n\nTry running \"composer require %s\".", $this->getMissingDependencyName(), $this->getMissingDependencyPackage()),
            )
        ;

        return Command::SUCCESS;
    }

    protected function getMissingDependencyName(): string
    {
        return 'MakerBundle';
    }

    protected function getMissingDependencyPackage(): string
    {
        return 'symfony/maker-bundle --dev';
    }
}
