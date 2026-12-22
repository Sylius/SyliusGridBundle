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
use Sylius\Component\Grid\Tui\Event\MenuSelectEvent;
use Sylius\Component\Grid\Tui\TerminalKeys;
use Symfony\Component\Tui\Input\Key;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Widget\AbstractWidget;
use Symfony\Component\Tui\Widget\FocusableInterface;
use Symfony\Component\Tui\Widget\FocusableTrait;
use Symfony\Component\Tui\Widget\KeybindingsTrait;
use Symfony\Component\Tui\Widget\VerticallyExpandableInterface;

/**
 * A menu for a sidebar: a list of items, a cursor, a filter typed after "/", and the current item in green.
 *
 * The grid TUI lists its grids with it; another interface its resources, for instance.
 *
 * @experimental
 */
class MenuWidget extends AbstractWidget implements FocusableInterface, VerticallyExpandableInterface
{
    use FocusableTrait;
    use KeybindingsTrait;

    /** @var array<string, string> the label of each item by value */
    private array $items = [];

    private ?string $current = null;

    private string $filter = '';

    private bool $filtering = false;

    private int $cursor = 0;

    private bool $expanded = true;

    /**
     * @param array<string, string> $items the label of each item by value
     */
    public function __construct(array $items = [])
    {
        $this->setItems($items);
    }

    /**
     * @param array<string, string> $items the label of each item by value
     */
    public function setItems(array $items): static
    {
        $this->items = $items;
        $this->cursor = 0;
        $this->invalidate();

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * The item shown as the current one, in green, the cursor going to it.
     */
    public function setCurrent(?string $value): static
    {
        $this->current = $value;
        $index = array_search($value, array_keys($this->filteredItems()), true);
        $this->cursor = false === $index ? $this->cursor : $index;
        $this->invalidate();

        return $this;
    }

    public function getCurrent(): ?string
    {
        return $this->current;
    }

    /**
     * The value of the item under the cursor.
     */
    public function getSelectedValue(): ?string
    {
        return array_keys($this->filteredItems())[$this->cursor] ?? null;
    }

    /**
     * Whether the filter is being typed: the menu takes every key then.
     */
    public function isFiltering(): bool
    {
        return $this->filtering;
    }

    /**
     * The number of items the filter keeps.
     */
    public function count(): int
    {
        return count($this->filteredItems());
    }

    /**
     * Listens to the choice of an item (enter by default).
     *
     * @param callable(MenuSelectEvent): void $callback
     */
    public function onSelect(callable $callback): static
    {
        return $this->on(MenuSelectEvent::class, $callback);
    }

    /**
     * @return array<string, string>
     */
    public function getHelp(): array
    {
        if ($this->filtering) {
            return ['type' => 'filter', 'enter' => 'done', 'esc' => 'clear'];
        }

        return ['↑↓' => 'move', 'enter' => 'open', '/' => 'filter'];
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

        $keybindings = $this->getKeybindings();
        $parser = $keybindings->getParser();
        $key = $parser->parse($data)['key'] ?? null;
        $text = '' !== $data && !preg_match('/[\x00-\x1F\x7F]/', $data) ? $data : TerminalKeys::pastedText($data) ?? $parser->decodePrintable($data);
        $count = $this->count();
        $this->invalidate();

        if ($this->filtering) {
            match (true) {
                'escape' === $key => [$this->filter, $this->filtering] = ['', false],
                'enter' === $key => $this->filtering = false,
                'backspace' === $key => $this->filter = mb_substr($this->filter, 0, -1),
                null !== $text && '' !== $text => $this->filter .= $text,
                default => null,
            };
            $this->cursor = 0;

            return;
        }

        match (true) {
            $keybindings->matches($data, 'menu_up') => $this->cursor = max(0, $this->cursor - 1),
            $keybindings->matches($data, 'menu_down') => $this->cursor = min(max(0, $count - 1), $this->cursor + 1),
            $keybindings->matches($data, 'menu_first') => $this->cursor = 0,
            $keybindings->matches($data, 'menu_last') => $this->cursor = max(0, $count - 1),
            $keybindings->matches($data, 'menu_filter') => $this->filtering = true,
            $keybindings->matches($data, 'menu_clear') => [$this->filter, $this->cursor] = ['', 0],
            $keybindings->matches($data, 'menu_select') => $this->select(),
            default => null,
        };
    }

    /**
     * The filter, then the items around the cursor.
     *
     * @return list<string>
     */
    public function render(RenderContext $context): array
    {
        $width = $context->getColumns();
        $height = max(1, $context->getRows());
        $items = $this->filteredItems();
        $this->cursor = min($this->cursor, max(0, count($items) - 1));
        $lines = [];

        if ($this->filtering || '' !== $this->filter) {
            $lines[] = Draw::fg('/ ', Draw::ACCENT) . $this->filter . ($this->filtering ? Draw::fg('▏', Draw::ACCENT) : '');
            $lines[] = Draw::rule($width);
        }

        $visible = max(1, $height - count($lines));
        $offset = max(0, min($this->cursor - intdiv($visible, 2), count($items) - $visible));
        $focused = $this->isFocused();

        foreach (array_slice($items, $offset, $visible, true) as $value => $label) {
            $value = (string) $value;
            $selected = $value === $this->getSelectedValue();
            $label = $value === $this->current ? Draw::fg($label, Draw::GREEN) : $label;

            $lines[] = match (true) {
                $selected && $focused => Draw::bold(Draw::fg('▸ ', Draw::ACCENT) . $label),
                $selected => Draw::fg('▸ ', Draw::DIM) . $label,
                default => '  ' . $label,
            };
        }

        if ([] === $items) {
            $lines[] = Draw::fg('Nothing matches.', Draw::DIM);
        }

        return array_values(array_map(static fn (string $line): string => Draw::fit($line, $width), $lines));
    }

    /**
     * @return array<string, string[]>
     */
    protected static function getDefaultKeybindings(): array
    {
        return [
            'menu_up' => [Key::UP, 'k'],
            'menu_down' => [Key::DOWN, 'j'],
            'menu_first' => [Key::HOME],
            'menu_last' => [Key::END],
            'menu_filter' => ['/'],
            'menu_clear' => [Key::ESCAPE],
            'menu_select' => [Key::ENTER, Key::RIGHT, 'l'],
        ];
    }

    private function select(): void
    {
        $value = $this->getSelectedValue();

        if (null !== $value) {
            $this->dispatch(new MenuSelectEvent($this, $value));
        }
    }

    /**
     * @return array<string, string>
     */
    private function filteredItems(): array
    {
        if ('' === $this->filter) {
            return $this->items;
        }

        $filter = mb_strtolower($this->filter);

        return array_filter($this->items, static fn (string $label, int|string $value): bool => str_contains(mb_strtolower($label), $filter) || str_contains(mb_strtolower((string) $value), $filter), \ARRAY_FILTER_USE_BOTH);
    }
}
