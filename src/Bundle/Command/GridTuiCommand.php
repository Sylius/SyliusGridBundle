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

use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Sylius\Component\Grid\Tui\TerminalKeys;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'sylius:grid:tui', description: 'Browse the data of the grids in the terminal')]
final class GridTuiCommand extends Command
{
    public function __construct(
        private readonly GridBrowserInterface $browser,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('grid', InputArgument::OPTIONAL, 'The code of the grid to open')
            ->addOption('snapshot', null, InputOption::VALUE_OPTIONAL, 'Print the screen instead of running, or write it to this file (as HTML for a .html file)', false)
            ->addOption('size', null, InputOption::VALUE_REQUIRED, 'The size of the snapshot, as COLUMNSxROWS', '120x30')
            ->addOption('keys', null, InputOption::VALUE_REQUIRED, 'The keys pressed before the snapshot, comma-separated (a name of TerminalKeys::NAMES like up, enter or escape, or the text typed)', '')
            ->setHelp(
                <<<'EOF'
The <info>%command.name%</info> command browses the data of the grids in the terminal:

  <info>php %command.full_name%</info>

To open a grid right away, pass its code:

  <info>php %command.full_name% app_book</info>

To print the screen without a terminal, after some keys:

  <info>php %command.full_name% app_book --snapshot --size=120x30 --keys=down,down,enter</info>
EOF
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var string|null $code */
        $code = $input->getArgument('grid');
        /** @var string|false|null $snapshot */
        $snapshot = $input->getOption('snapshot');

        if (false === $snapshot) {
            if (!$input->isInteractive()) {
                (new SymfonyStyle($input, $output))->error('The grid TUI needs an interactive terminal; use --snapshot to print the screen.');

                return Command::FAILURE;
            }

            $this->browser->run($code);

            return Command::SUCCESS;
        }

        /** @var string $size */
        $size = $input->getOption('size');

        if (1 !== preg_match('/^(\d+)x(\d+)$/', $size, $matches)) {
            (new SymfonyStyle($input, $output))->error('The size must be COLUMNSxROWS, like 120x30.');

            return Command::INVALID;
        }

        /** @var string $keys */
        $keys = $input->getOption('keys');
        $keys = TerminalKeys::parse($keys);

        $html = null !== $snapshot && str_ends_with($snapshot, '.html');
        $screen = $this->browser->snapshot((int) $matches[1], (int) $matches[2], $code, $keys, $html);

        if (null === $snapshot) {
            $output->writeln($screen, OutputInterface::OUTPUT_RAW);

            return Command::SUCCESS;
        }

        if (false === @file_put_contents($snapshot, $screen)) {
            (new SymfonyStyle($input, $output))->error(\sprintf('The screen could not be written to "%s".', $snapshot));

            return Command::FAILURE;
        }

        $output->writeln(\sprintf('The screen is written to <info>%s</info>.', $snapshot));

        return Command::SUCCESS;
    }
}
