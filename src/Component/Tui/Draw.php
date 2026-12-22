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

use Symfony\Component\Tui\Ansi\AnsiUtils;
use Symfony\Component\Tui\Ansi\TextWrapper;

/**
 * Drawing primitives of the grid TUI: 256 colors, boxes and columns, as lines of ANSI text.
 *
 * No background is ever painted: the TUI keeps the one of the terminal, light or dark.
 *
 * @experimental
 */
final class Draw
{
    public const ACCENT = 36;

    public const GREEN = 114;

    public const YELLOW = 221;

    public const RED = 203;

    public const GRAY = 246;

    public const DIM = 242;

    public const BORDER = 239;

    public static function fg(string $text, int $color): string
    {
        return "\e[38;5;{$color}m{$text}\e[39m";
    }

    public static function bold(string $text): string
    {
        return "\e[1m{$text}\e[22m";
    }

    public static function underline(string $text): string
    {
        return "\e[4m{$text}\e[24m";
    }

    public static function reverse(string $text): string
    {
        return "\e[7m{$text}\e[27m";
    }

    public static function badge(string $text, int $background, int $foreground = 16): string
    {
        return "\e[48;5;{$background}m\e[38;5;{$foreground}m\e[1m {$text} \e[22m\e[39m\e[49m";
    }

    public static function width(string $text): int
    {
        return AnsiUtils::visibleWidth($text);
    }

    /**
     * The text cut or padded to exactly this width.
     */
    public static function fit(string $text, int $width): string
    {
        if ($width <= 0) {
            return '';
        }

        return AnsiUtils::truncateToWidth($text, $width, '…', true);
    }

    /**
     * The text cut to this width, not padded.
     */
    public static function cut(string $text, int $width): string
    {
        if ($width <= 0) {
            return '';
        }

        return AnsiUtils::truncateToWidth($text, $width, '…');
    }

    /**
     * The left text, then the right one at the end of the width.
     */
    public static function spread(string $left, string $right, int $width): string
    {
        $space = $width - self::width($left) - self::width($right);

        if ($space < 1) {
            return self::fit(self::fit($left, max(0, $width - self::width($right) - 1)) . ' ' . $right, $width);
        }

        return $left . str_repeat(' ', $space) . $right;
    }

    /**
     * @return list<string>
     */
    public static function wrap(string $text, int $width): array
    {
        return array_values(TextWrapper::wrapTextWithAnsi($text, max(1, $width)));
    }

    /**
     * A rounded box around the lines, with a title in its top border; the inner width is the width minus 4.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    public static function box(array $lines, int $width, int $height, string $title = '', bool $focused = false): array
    {
        $inner = max(0, $width - 4);
        $color = $focused ? self::ACCENT : self::BORDER;
        [$topLeft, $horizontal, $topRight, $side, $bottomLeft, $bottomRight] = $focused
            ? ['┏', '━', '┓', '┃', '┗', '┛']
            : ['╭', '─', '╮', '│', '╰', '╯'];

        $title = '' === $title ? '' : ' ' . self::cut($title, max(0, $width - 6)) . ' ';
        $titleWidth = '' === $title ? 0 : self::width($title);
        $top = self::fg($topLeft . $horizontal, $color)
            . ('' === $title ? '' : self::bold($focused ? self::fg($title, self::ACCENT) : $title))
            . self::fg(str_repeat($horizontal, max(0, $width - 3 - $titleWidth)) . $topRight, $color);

        $lines = array_slice(array_pad($lines, max(0, $height - 2), ''), 0, max(0, $height - 2));
        $side = self::fg($side, $color);
        $out = [$top];

        foreach ($lines as $line) {
            $out[] = $side . ' ' . self::fit($line, $inner) . ' ' . $side;
        }

        $out[] = self::fg($bottomLeft . str_repeat($horizontal, max(0, $width - 2)) . $bottomRight, $color);

        return $out;
    }

    public static function rule(int $width): string
    {
        return self::fg(str_repeat('─', max(0, $width)), self::BORDER);
    }

    /**
     * Blocks of lines side by side, each padded to its width.
     *
     * @param list<list<string>> $blocks
     * @param list<int> $widths
     *
     * @return list<string>
     */
    public static function columns(array $blocks, array $widths, int $gap = 1): array
    {
        $height = max(array_map('count', $blocks) ?: [0]);
        $lines = [];

        for ($row = 0; $row < $height; ++$row) {
            $cells = [];

            foreach ($blocks as $index => $block) {
                $cells[] = self::fit($block[$row] ?? '', $widths[$index]);
            }

            $lines[] = implode(str_repeat(' ', $gap), $cells);
        }

        return $lines;
    }

    /**
     * Keys and what they do, as "key label · key label".
     *
     * @param array<int|string, string> $keys a key as a digit is an integer key
     */
    public static function keys(array $keys): string
    {
        $parts = [];

        foreach ($keys as $key => $label) {
            // A key as a digit ("1") is an integer key of the array
            $parts[] = self::bold(self::fg((string) $key, self::ACCENT)) . ' ' . self::fg($label, self::GRAY);
        }

        return implode(self::fg(' · ', self::DIM), $parts);
    }

    /**
     * Properties as "name  value" lines, the names in a column, the long values wrapped under their value.
     *
     * @param array<string, string> $properties
     *
     * @return list<string>
     */
    public static function properties(array $properties, int $width): array
    {
        $nameWidth = min(24, max(array_map(static fn (int|string $name): int => self::width((string) $name), array_keys($properties)) ?: [0]));
        $valueWidth = max(10, $width - $nameWidth - 2);
        $lines = [];

        foreach ($properties as $name => $value) {
            $value = '' === $value ? self::fg('—', self::DIM) : $value;

            foreach (self::wrap($value, $valueWidth) as $line => $text) {
                $label = 0 === $line ? self::bold(self::fg(self::fit((string) $name, $nameWidth), self::ACCENT)) : str_repeat(' ', $nameWidth);
                $lines[] = $label . '  ' . $text;
            }
        }

        return $lines;
    }
}
