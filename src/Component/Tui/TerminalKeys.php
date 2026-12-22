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

/**
 * Keys named in a command line ("down,down,enter,Jur") as the input a terminal sends, for the snapshots.
 *
 * @experimental
 */
final class TerminalKeys
{
    public const NAMES = [
        'up' => "\e[A",
        'down' => "\e[B",
        'right' => "\e[C",
        'left' => "\e[D",
        'enter' => "\r",
        'tab' => "\t",
        'escape' => "\e",
        'backspace' => "\x7f",
        'delete' => "\e[3~",
        'home' => "\e[H",
        'end' => "\e[F",
        'page_up' => "\e[5~",
        'page_down' => "\e[6~",
        'space' => ' ',
        'comma' => ',',
        'ctrl+r' => "\x12",
    ];

    /**
     * @return list<string> the input of each key, a name of NAMES or the text itself
     */
    public static function parse(string $keys): array
    {
        return array_map(
            static fn (string $key): string => self::NAMES[$key] ?? $key,
            array_values(array_filter(explode(',', $keys), static fn (string $key): bool => '' !== $key)),
        );
    }

    /**
     * The text of a paste, on a single line and without control characters: a terminal sends it between two markers.
     *
     * @return string|null null when the input is not a paste
     */
    public static function pastedText(string $data): ?string
    {
        return 1 === preg_match('/^\e\[200~(.*)\e\[201~$/s', $data, $matches) ? HtmlText::toLine($matches[1]) : null;
    }
}
