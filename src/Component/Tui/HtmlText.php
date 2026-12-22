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
 * The HTML a field of a grid renders, as a line of text for a terminal.
 *
 * @experimental
 */
final class HtmlText
{
    /**
     * The HTML of a field as a single line of text.
     */
    public static function toText(string $html): string
    {
        $text = (string) preg_replace('#<(br|/p|/div|/li|/td|/tr)\b[^>]*>#i', ' ', $html);
        $text = html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        $text = self::toLine($text);

        return '' === $text ? self::toLine(self::imagesToText($html)) : $text;
    }

    /**
     * The text on a single line, without control characters: an escape sequence in the data must not reach the terminal.
     */
    public static function toLine(string $text): string
    {
        return trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', mb_scrub($text, 'UTF-8')));
    }

    /**
     * The images of a field without text, as their alternative text or the name of their file: an avatar,
     * a thumbnail, drawn by an <img> or as the background of an element.
     */
    private static function imagesToText(string $html): string
    {
        $names = [];
        preg_match_all('#<img\b[^>]*>|url\(\s*([\'"]?)([^\'")]+)\1\s*\)#i', $html, $matches, \PREG_SET_ORDER);

        foreach ($matches as $match) {
            if (str_starts_with(strtolower($match[0]), '<img')) {
                $alt = preg_match('#\balt\s*=\s*([\'"])(.*?)\1#is', $match[0], $attribute) ? trim(html_entity_decode($attribute[2], \ENT_QUOTES | \ENT_HTML5, 'UTF-8')) : '';
                $source = preg_match('#\bsrc\s*=\s*([\'"])(.*?)\1#is', $match[0], $attribute) ? $attribute[2] : '';
                $names[] = '' !== $alt ? $alt : self::fileName($source);

                continue;
            }

            $names[] = self::fileName($match[2] ?? '');
        }

        return implode(', ', array_filter(array_unique($names), static fn (string $name): bool => '' !== $name));
    }

    /**
     * The name of the file of a URL, without its query string nor the unique prefix of an upload
     * ("6b0e9d144272a_avatar.png", from uniqid()); nothing for an inline image.
     */
    private static function fileName(string $url): string
    {
        $url = html_entity_decode(trim($url), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        if ('' === $url || str_starts_with($url, 'data:')) {
            return '';
        }

        $name = rawurldecode(basename((string) parse_url($url, \PHP_URL_PATH)));

        return (string) preg_replace('/^[0-9a-f]{13}_(?=.)/', '', $name);
    }
}
