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
 * A field of a Symfony form, to be typed in a terminal: a text, a choice, a checkbox or the path of a file.
 *
 * Its group is the field of the form it belongs to (a filter of a grid, a field of a resource), and its path
 * is where its value goes in the submitted data, as a browser would send it: ['title', 'value'] for title[value].
 *
 * @experimental
 */
final class FormInput
{
    public const TEXT = 'text';

    public const CHOICE = 'choice';

    public const CHECKBOX = 'checkbox';

    /** A file, typed as the path of a local one */
    public const FILE = 'file';

    /**
     * @param list<string> $path
     * @param string|list<string> $value the value as submitted, a list for a multiple choice
     * @param list<array{label: string, value: string}> $choices
     * @param list<string> $errors the errors of the field after a submit
     * @param (\Closure(string): list<array{label: string, value: string}>)|null $search the search of the choices of an autocomplete field
     * @param string|null $entry the key of the entry of a collection the field belongs to: an entry left empty is not submitted
     */
    public function __construct(
        public readonly string $group,
        public readonly string $groupLabel,
        public readonly array $path,
        public readonly string $label,
        public readonly string $kind,
        public readonly string|array $value,
        public readonly array $choices = [],
        public readonly bool $multiple = false,
        public readonly array $errors = [],
        public readonly ?\Closure $search = null,
        public readonly ?string $entry = null,
    ) {
    }

    /**
     * The key of the input among the others: its path joined.
     */
    public function getKey(): string
    {
        return implode('.', $this->path);
    }

    /**
     * The label of a choice, to be shown: the value itself, without control characters, when it is not a known one.
     */
    public function getChoiceLabel(string $value): string
    {
        foreach ($this->choices as $choice) {
            if ($choice['value'] === $value) {
                return $choice['label'];
            }
        }

        return HtmlText::toLine($value);
    }
}
