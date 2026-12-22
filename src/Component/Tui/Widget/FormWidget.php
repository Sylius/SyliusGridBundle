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

namespace Sylius\Component\Grid\Tui\Widget;

use Sylius\Component\Grid\Tui\Draw;
use Sylius\Component\Grid\Tui\Event\FormCancelEvent;
use Sylius\Component\Grid\Tui\Event\FormSubmitEvent;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\HtmlText;
use Sylius\Component\Grid\Tui\TerminalKeys;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Widget\AbstractWidget;
use Symfony\Component\Tui\Widget\FocusableInterface;
use Symfony\Component\Tui\Widget\FocusableTrait;
use Symfony\Component\Tui\Widget\KeybindingsTrait;
use Symfony\Component\Tui\Widget\VerticallyExpandableInterface;

/**
 * The inputs of a Symfony form, a field per line: texts are typed, choices picked, checkboxes ticked,
 * and the errors of a submit shown under their field.
 *
 * It takes every key, the letters being typed: enter submits the values, escape cancels. The grid widget
 * uses it for its filters; another interface for the form of a resource, for instance.
 *
 * @experimental
 */
class FormWidget extends AbstractWidget implements FocusableInterface, VerticallyExpandableInterface
{
    use FocusableTrait;
    use KeybindingsTrait;

    private string $title = '';

    /** @var list<FormInput> */
    private array $inputs = [];

    /** @var list<string> the errors of the form itself */
    private array $errors = [];

    /** @var array<string, string|list<string>> the value of each input by key, as typed */
    private array $values = [];

    private int $cursor = 0;

    /** The choice under the cursor in a multiple choice */
    private int $choiceCursor = 0;

    /** @var array<string, string> the search typed in each autocomplete input by key */
    private array $queries = [];

    /** @var array<string, list<array{label: string, value: string}>> the choices found by the search of each autocomplete input by key */
    private array $results = [];

    /** @var array<string, string> the error of the last search of each autocomplete input by key */
    private array $searchErrors = [];

    /** @var (\Closure(array<string, string|list<string>>, list<FormInput>): string)|null */
    private ?\Closure $footer = null;

    private bool $expanded = true;

    /**
     * Shows these inputs, with their values and errors, the cursor on the first one with an error.
     *
     * @param list<FormInput> $inputs
     * @param list<string> $errors the errors of the form itself
     */
    public function setInputs(array $inputs, string $title = '', array $errors = []): static
    {
        $this->inputs = $inputs;
        $this->title = $title;
        $this->errors = $errors;
        $this->values = [];
        $this->queries = [];
        $this->results = [];
        $this->searchErrors = [];
        $this->choiceCursor = 0;
        $this->cursor = 0;

        foreach ($inputs as $index => $input) {
            if ([] !== $input->errors) {
                $this->cursor = $index;

                break;
            }
        }

        $this->invalidate();

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @return list<FormInput>
     */
    public function getInputs(): array
    {
        return $this->inputs;
    }

    /**
     * The value of each input by key, the typed one or the one of the input.
     *
     * @return array<string, string|list<string>>
     */
    public function getValues(): array
    {
        $values = [];

        foreach ($this->inputs as $input) {
            $values[$input->getKey()] = $this->values[$input->getKey()] ?? $input->value;
        }

        return $values;
    }

    /**
     * A line under the inputs, drawn from their values: what they will do, for instance.
     *
     * @param (callable(array<string, string|list<string>>, list<FormInput>): string)|null $footer
     */
    public function setFooter(?callable $footer): static
    {
        $this->footer = null === $footer ? null : $footer(...);

        return $this;
    }

    /**
     * @param callable(FormSubmitEvent): void $callback
     */
    public function onSubmit(callable $callback): static
    {
        return $this->on(FormSubmitEvent::class, $callback);
    }

    /**
     * @param callable(FormCancelEvent): void $callback
     */
    public function onCancel(callable $callback): static
    {
        return $this->on(FormCancelEvent::class, $callback);
    }

    /**
     * The keys of the widget and what they do, for a help line.
     *
     * @return array<string, string>
     */
    public function getHelp(): array
    {
        return ['↑↓' => 'field', '←→' => 'choice', 'space' => 'tick', 'type' => 'text', 'enter' => 'submit', 'esc' => 'cancel', 'ctrl+r' => 'clear'];
    }

    public function expandVertically(bool $expand): static
    {
        $this->expanded = $expand;

        return $this;
    }

    public function isVerticallyExpanded(): bool
    {
        return $this->expanded;
    }

    public function handleInput(string $data): void
    {
        if (null !== $this->onInput && ($this->onInput)($data)) {
            return;
        }

        $parser = $this->getKeybindings()->getParser();

        if ($parser->isKeyRelease($data)) {
            return;
        }

        $key = $parser->parse($data)['key'] ?? null;
        $text = '' !== $data && !preg_match('/[\x00-\x1F\x7F]/', $data) ? $data : TerminalKeys::pastedText($data) ?? $parser->decodePrintable($data);

        if ('escape' === $key) {
            $this->dispatch(new FormCancelEvent($this));

            return;
        }

        if ('enter' === $key) {
            $this->dispatch(new FormSubmitEvent($this, $this->getValues()));

            return;
        }

        $input = $this->inputs[$this->cursor] ?? null;

        if (null === $input) {
            return;
        }

        $value = $this->values[$input->getKey()] ?? $input->value;
        $this->invalidate();

        match (true) {
            'ctrl+r' === $key => $this->clear(),
            'up' === $key, 'shift+tab' === $key => [$this->cursor, $this->choiceCursor] = [max(0, $this->cursor - 1), 0],
            'down' === $key, 'tab' === $key => [$this->cursor, $this->choiceCursor] = [min(count($this->inputs) - 1, $this->cursor + 1), 0],
            FormInput::TEXT === $input->kind, FormInput::FILE === $input->kind => $this->typeText($input, is_array($value) ? '' : $value, $key, $text),
            FormInput::CHECKBOX === $input->kind => in_array($key, ['space', 'left', 'right'], true) || ' ' === $text
                ? $this->values[$input->getKey()] = '' === $value ? $input->choices[0]['value'] : ''
                : null,
            null !== $input->search && $this->search($input, $key, $text) => null,
            $input->multiple => $this->tickChoice($input, is_array($value) ? $value : [], $key, $text),
            default => $this->cycleChoice($input, is_array($value) ? '' : $value, $key),
        };
    }

    /**
     * The title, the inputs and their errors, then the footer.
     *
     * @return list<string>
     */
    public function render(RenderContext $context): array
    {
        $width = $context->getColumns();
        $height = max(4, $context->getRows());
        $labels = [];

        foreach ($this->inputs as $index => $input) {
            $previous = $this->inputs[$index - 1] ?? null;
            $groupLabel = null !== $previous && $previous->group === $input->group ? '' : $input->groupLabel;
            $labels[] = $groupLabel . ('' === $input->label ? '' : ('' === $groupLabel ? '  ' : ' ') . Draw::fg('› ' . $input->label, Draw::GRAY));
        }

        $labelWidth = min(32, max(array_map(static fn (string $label): int => Draw::width($label), $labels) ?: [0]));
        $valueWidth = max(10, $width - $labelWidth - 4);
        $lines = ['' === $this->title ? '' : Draw::bold(Draw::fg($this->title, Draw::ACCENT)), Draw::rule($width)];

        foreach ($this->errors as $error) {
            $lines[] = Draw::fg('⚠ ' . $error, Draw::RED);
        }

        // An input and its errors, the ones around the cursor when they do not fit
        $blocks = [];

        foreach ($this->inputs as $index => $input) {
            $current = $index === $this->cursor;
            $value = $this->values[$input->getKey()] ?? $input->value;
            $marker = $current ? Draw::fg('▸ ', Draw::ACCENT) : '  ';
            $label = Draw::fit($current ? Draw::bold($labels[$index]) : $labels[$index], $labelWidth);
            $block = [$marker . $label . '  ' . $this->drawValue($input, $value, $current, $valueWidth)];

            $searchError = $this->searchErrors[$input->getKey()] ?? null;

            foreach (null === $searchError ? $input->errors : [...$input->errors, $searchError] as $error) {
                $block[] = str_repeat(' ', $labelWidth + 4) . Draw::fg('⚠ ' . $error, Draw::RED);
            }

            $blocks[] = $block;
        }

        $available = $height - count($lines) - (null === $this->footer ? 0 : 2);
        $first = $this->cursor;
        $last = $this->cursor;
        $used = count($blocks[$this->cursor] ?? []);

        while (true) {
            $grown = false;

            if (isset($blocks[$last + 1]) && $used + count($blocks[$last + 1]) <= $available) {
                $used += count($blocks[++$last]);
                $grown = true;
            }

            if (isset($blocks[$first - 1]) && $used + count($blocks[$first - 1]) <= $available) {
                $used += count($blocks[--$first]);
                $grown = true;
            }

            if (!$grown) {
                break;
            }
        }

        for ($index = $first; $index <= $last && isset($blocks[$index]); ++$index) {
            array_push($lines, ...$blocks[$index]);
        }

        if (null !== $this->footer) {
            $lines = array_pad($lines, max(count($lines), $height - 2), '');
            $lines[] = Draw::rule($width);
            $lines[] = Draw::fg(($this->footer)($this->getValues(), $this->inputs), Draw::DIM);
        }

        return array_values(array_map(static fn (string $line): string => Draw::fit($line, $width), $lines));
    }

    private function clear(): void
    {
        foreach ($this->inputs as $input) {
            $this->values[$input->getKey()] = $input->multiple ? [] : '';
        }
    }

    private function typeText(FormInput $input, string $value, ?string $key, ?string $text): void
    {
        $this->values[$input->getKey()] = match (true) {
            'backspace' === $key => mb_substr($value, 0, -1),
            'delete' === $key => '',
            null !== $text && '' !== $text => $value . $text,
            default => $value,
        };
    }

    /**
     * Types the search of an autocomplete input: the choices it finds take the place of the ones of the input,
     * the first one chosen for a single choice.
     *
     * @return bool whether the key was taken by the search
     */
    private function search(FormInput $input, ?string $key, ?string $text): bool
    {
        \assert(null !== $input->search);
        $query = $this->queries[$input->getKey()] ?? '';

        $query = match (true) {
            'backspace' === $key => mb_substr($query, 0, -1),
            // Space ticks a choice, the arrows move among them: the other letters are typed
            null !== $text && '' !== $text && ' ' !== $text => $query . $text,
            default => null,
        };

        if (null === $query) {
            return false;
        }

        $this->queries[$input->getKey()] = $query;
        $this->results[$input->getKey()] = [];
        unset($this->searchErrors[$input->getKey()]);

        try {
            $this->results[$input->getKey()] = '' === $query ? [] : ($input->search)($query);
        } catch (\Throwable $exception) {
            // Access denied to the autocompleter, a failed query: the interface keeps running
            $this->searchErrors[$input->getKey()] = HtmlText::toLine($exception->getMessage());
        }

        $this->choiceCursor = 0;

        if (!$input->multiple && '' !== $query) {
            $this->values[$input->getKey()] = $this->results[$input->getKey()][0]['value'] ?? '';
        }

        return true;
    }

    /**
     * The choices of an input: the ones its search found, or its own.
     *
     * @return list<array{label: string, value: string}>
     */
    private function choicesOf(FormInput $input): array
    {
        return $this->results[$input->getKey()] ?? [] ?: $input->choices;
    }

    private function choiceLabel(FormInput $input, string $value): string
    {
        foreach ($this->choicesOf($input) as $choice) {
            if ($choice['value'] === $value) {
                return $choice['label'];
            }
        }

        return $input->getChoiceLabel($value);
    }

    /**
     * Moves among the choices of a single choice, an empty one first unless it has its own.
     */
    private function cycleChoice(FormInput $input, string $value, ?string $key): void
    {
        if ('left' !== $key && 'right' !== $key) {
            return;
        }

        $values = array_column($this->choicesOf($input), 'value');
        $values = in_array('', $values, true) ? $values : ['', ...$values];
        $index = (int) array_search($value, $values, true);
        $index = ($index + ('right' === $key ? 1 : -1) + count($values)) % count($values);
        $this->values[$input->getKey()] = $values[$index];
    }

    /**
     * Moves the cursor among the choices of a multiple choice, space ticking the one under it.
     *
     * @param list<string> $value
     */
    private function tickChoice(FormInput $input, array $value, ?string $key, ?string $text): void
    {
        $choices = $this->choicesOf($input);
        $count = count($choices);

        if (0 === $count) {
            return;
        }

        if ('left' === $key || 'right' === $key) {
            $this->choiceCursor = ($this->choiceCursor + ('right' === $key ? 1 : -1) + $count) % $count;

            return;
        }

        if ('space' !== $key && ' ' !== $text) {
            return;
        }

        $choice = $choices[$this->choiceCursor]['value'];
        $this->values[$input->getKey()] = in_array($choice, $value, true)
            ? array_values(array_filter($value, static fn (string $ticked): bool => $ticked !== $choice))
            : [...$value, $choice];
    }

    /**
     * The text typed as it is, its spaces included, but without the control characters its initial value may hold.
     */
    private function printable(string $value): string
    {
        return (string) preg_replace('/\p{Cc}/u', '', mb_scrub($value, 'UTF-8'));
    }

    /**
     * @param string|list<string> $value
     */
    private function drawValue(FormInput $input, string|array $value, bool $current, int $width): string
    {
        if (FormInput::TEXT === $input->kind) {
            $text = is_array($value) ? '' : $this->printable($value);

            return Draw::underline(Draw::fit($text . ($current ? '▏' : ''), min($width, 40)));
        }

        if (FormInput::FILE === $input->kind) {
            $text = is_array($value) ? '' : $this->printable($value);
            $hint = '' === $text ? Draw::fg(' the path of a file to upload', Draw::DIM) : '';

            return Draw::underline(Draw::fit($text . ($current ? '▏' : ''), min($width, 40))) . $hint;
        }

        if (FormInput::CHECKBOX === $input->kind) {
            return ('' === $value ? '☐' : Draw::fg('☑', Draw::ACCENT)) . ' ' . $input->choices[0]['label'];
        }

        // An autocomplete input shows its search beside its choice
        $query = $this->queries[$input->getKey()] ?? '';
        $search = null === $input->search || !$current ? '' : Draw::fg('' === $query ? '  type to search' : \sprintf('  ⌕ %s (%d found)', $query, count($this->results[$input->getKey()] ?? [])), Draw::DIM);

        if (!$input->multiple) {
            $label = '' === $value || is_array($value) ? Draw::fg('—', Draw::DIM) : $this->choiceLabel($input, $value);

            return ($current ? Draw::fg('‹ ', Draw::ACCENT) . Draw::bold($label) . Draw::fg(' ›', Draw::ACCENT) : $label) . $search;
        }

        $ticked = is_array($value) ? $value : [];
        $parts = [];

        foreach ($this->choicesOf($input) as $index => $choice) {
            $part = (in_array($choice['value'], $ticked, true) ? Draw::fg('☑', Draw::ACCENT) : '☐') . ' ' . $choice['label'];
            $parts[] = $current && $index === $this->choiceCursor ? Draw::reverse($part) : $part;
        }

        // The choices scroll to keep the one under the cursor in sight
        $first = 0;

        while ($current && $first < $this->choiceCursor && Draw::width(implode('  ', array_slice($parts, $first, $this->choiceCursor - $first + 1))) > $width - 2) {
            ++$first;
        }

        return $search . ($first > 0 ? Draw::fg('… ', Draw::DIM) : '') . implode('  ', array_slice($parts, $first));
    }
}
