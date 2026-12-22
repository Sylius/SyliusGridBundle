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

namespace Sylius\Component\Grid\Tui;

use Symfony\Component\Tui\Terminal\TerminalInterface;

/**
 * The screen of the sylius:grid:tui command.
 *
 * @experimental
 */
interface GridBrowserInterface
{
    /**
     * Runs until the user quits.
     */
    public function run(?string $code = null, ?TerminalInterface $terminal = null): void;

    /**
     * The screen after these keys, as HTML or as plain text: for the documentation, and to check the layout without a terminal.
     *
     * @param list<string> $keys raw terminal input, one key each
     */
    public function snapshot(int $columns, int $rows, ?string $code = null, array $keys = [], bool $html = false): string;
}
