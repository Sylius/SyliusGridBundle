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
use Sylius\Component\Grid\Tui\Event\GridRowChangeEvent;
use Sylius\Component\Grid\Tui\Event\GridRowSelectEvent;
use Sylius\Component\Grid\Tui\GridPage;
use Sylius\Component\Grid\Tui\GridPageLoaderInterface;
use Sylius\Component\Grid\Tui\HtmlText;
use Symfony\Component\Tui\Input\Key;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Widget\AbstractWidget;
use Symfony\Component\Tui\Widget\FocusableInterface;
use Symfony\Component\Tui\Widget\FocusableTrait;
use Symfony\Component\Tui\Widget\KeybindingsTrait;
use Symfony\Component\Tui\Widget\VerticallyExpandableInterface;

/**
 * The data of a grid as a table: its rows, a cursor on a row and a column, the pagination, the sorting,
 * the rows per page and the filters, loaded through the driver of the grid.
 *
 * A widget of its own, to be reused by other terminal interfaces: they add it to their layout, listen to
 * onSelect() and onRowChange(), and read getSelectedItem() to act on the object of the row.
 *
 * @experimental
 */
class GridWidget extends AbstractWidget implements FocusableInterface, VerticallyExpandableInterface
{
    use FocusableTrait;
    use KeybindingsTrait;

    private const COLUMN_MAX_WIDTH = 40;

    private const COLUMN_SEPARATOR = ' │ ';

    private const DEFAULT_LIMITS = [10, 25, 50];

    /** The width of the mark of a ticked row */
    private const TICK_WIDTH = 2;

    private ?string $code = null;

    private ?GridPage $page = null;

    private int $pageNumber = 1;

    private ?int $limit = null;

    /** @var array<string, string>|null */
    private ?array $sorting = null;

    private int $rowCursor = 0;

    private int $columnCursor = 0;

    private int $columnOffset = 0;

    private int $rowOffset = 0;

    private bool $expanded = true;

    /** Whether rows can be ticked, for an action on several of them */
    private bool $multiSelect = false;

    /** @var array<int, true> the rows of the page ticked, by index */
    private array $ticked = [];

    /** @var array<string, mixed>|null the criteria of the filters, the default ones of the grid when null */
    private ?array $criteria = null;

    private bool $filtering = false;

    /** The form of the filters, shown in place of the table while they are typed */
    private readonly FormWidget $filterForm;

    public function __construct(
        private readonly GridPageLoaderInterface $loader,
        ?Keybindings $keybindings = null,
    ) {
        if (null !== $keybindings) {
            $this->setKeybindings($keybindings);
        }

        $this->filterForm = new FormWidget();
        $this->filterForm
            ->onSubmit(function (): void {
                $this->closeFilters(true);
            })
            ->onCancel(function (): void {
                $this->closeFilters();
            })
            ->setFooter(function (array $values, array $inputs): string {
                $query = HtmlText::toLine(urldecode(http_build_query(['criteria' => $this->loader->toCriteria($inputs, $values)])));

                return '' === $query ? 'No criteria: every row.' : '?' . $query;
            })
        ;
    }

    /**
     * Opens a grid on its first page, with its default sorting and rows per page.
     */
    public function open(string $code): static
    {
        $this->code = $code;
        $this->pageNumber = 1;
        $this->limit = null;
        $this->sorting = null;
        $this->rowCursor = 0;
        $this->columnCursor = 0;
        $this->columnOffset = 0;
        $this->rowOffset = 0;
        $this->criteria = null;
        $this->filtering = false;

        return $this->reload();
    }

    /**
     * Filters the grid with these criteria, as the HTML grid sends them (criteria[title][value]=…);
     * null goes back to the default criteria of the grid.
     *
     * @param array<string, mixed>|null $criteria
     */
    public function setCriteria(?array $criteria): static
    {
        $this->criteria = $criteria;
        $this->pageNumber = 1;
        $this->rowCursor = 0;

        return $this->reload();
    }

    /**
     * The criteria of the filters the current page is loaded with.
     *
     * @return array<string, mixed>
     */
    public function getCriteria(): array
    {
        return $this->page->criteria ?? [];
    }

    /**
     * Whether the form of the filters is open: it takes every key then, the letters being typed in it.
     */
    public function isFiltering(): bool
    {
        return $this->filtering;
    }

    /**
     * Opens the form of the filters, filled with the current criteria.
     */
    public function openFilters(): static
    {
        if (null === $this->code || null === $this->page || !$this->page->filterable) {
            return $this;
        }

        $inputs = $this->loader->getFilterInputs($this->code, $this->page->criteria);
        $this->filterForm->setInputs($inputs, 'Filters');
        $this->filtering = [] !== $inputs;
        $this->invalidate();

        return $this;
    }

    /**
     * Closes the form of the filters, applying its values or not.
     */
    public function closeFilters(bool $apply = false): static
    {
        if (!$this->filtering) {
            return $this;
        }

        $this->filtering = false;
        $this->invalidate();

        return $apply ? $this->setCriteria($this->loader->toCriteria($this->filterForm->getInputs(), $this->filterForm->getValues())) : $this;
    }

    /**
     * Loads the current page again, after a change of the data for instance.
     */
    public function reload(): static
    {
        if (null === $this->code) {
            return $this;
        }

        $this->page = $this->loader->load($this->code, $this->pageNumber, $this->limit, $this->sorting, $this->criteria);
        $this->pageNumber = $this->page->page;
        $this->limit = $this->page->limit;
        $this->sorting = $this->page->sorting;
        $this->rowCursor = min($this->rowCursor, max(0, count($this->page->rows) - 1));
        $this->columnCursor = min($this->columnCursor, max(0, count($this->page->columns) - 1));
        // The rows of a page loaded again may not be the ones ticked
        $this->ticked = [];
        $this->invalidate();
        $this->dispatch(new GridRowChangeEvent($this, $this->page, $this->rowCursor));

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function getPage(): ?GridPage
    {
        return $this->page;
    }

    public function getSelectedIndex(): int
    {
        return $this->rowCursor;
    }

    /**
     * The object (or array) of the row under the cursor, as the driver of the grid returned it.
     */
    public function getSelectedItem(): mixed
    {
        return $this->page?->items[$this->rowCursor] ?? null;
    }

    /**
     * Lets rows be ticked (space for one, "a" for the page), for an action on several of them, as the checkboxes
     * of the HTML grid; the ticks are those of the current page, dropped when it is loaded again.
     */
    public function setMultiSelect(bool $multiSelect): static
    {
        $this->multiSelect = $multiSelect;
        $this->ticked = [];
        $this->invalidate();

        return $this;
    }

    public function isMultiSelect(): bool
    {
        return $this->multiSelect;
    }

    /**
     * The objects (or arrays) of the rows ticked, in their order on the page.
     *
     * @return list<mixed>
     */
    public function getSelectedItems(): array
    {
        $items = [];

        foreach (array_keys($this->ticked) as $index) {
            if (array_key_exists($index, $this->page->items ?? [])) {
                $items[$index] = $this->page?->items[$index];
            }
        }

        ksort($items);

        return array_values($items);
    }

    public function clearSelection(): static
    {
        $this->ticked = [];
        $this->invalidate();

        return $this;
    }

    /**
     * Listens to the choice of a row (enter by default).
     *
     * @param callable(GridRowSelectEvent): void $callback
     */
    public function onSelect(callable $callback): static
    {
        return $this->on(GridRowSelectEvent::class, $callback);
    }

    /**
     * Listens to the moves of the cursor between rows and to the loads of a page.
     *
     * @param callable(GridRowChangeEvent): void $callback
     */
    public function onRowChange(callable $callback): static
    {
        return $this->on(GridRowChangeEvent::class, $callback);
    }

    /**
     * The keys of the widget and what they do, for a help line.
     *
     * @return array<string, string>
     */
    public function getHelp(): array
    {
        if ($this->filtering) {
            return ['enter' => 'apply'] + $this->filterForm->getHelp();
        }

        return ['↑↓←→' => 'move', 'n p' => 'page', 's' => 'sort', '+ -' => 'per page']
            + (($this->page->filterable ?? false) ? ['f' => 'filter'] : [])
            + ($this->multiSelect ? ['space' => 'tick', 'a' => 'tick all'] : [])
            + ['enter' => 'select', 'r' => 'reload'];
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

        if (null === $this->page) {
            return;
        }

        if ($this->filtering) {
            $this->filterForm->handleInput($data);
            $this->invalidate();

            return;
        }

        $keybindings = $this->getKeybindings();

        match (true) {
            $keybindings->matches($data, 'grid_up') => $this->moveRow(-1),
            $keybindings->matches($data, 'grid_down') => $this->moveRow(1),
            $keybindings->matches($data, 'grid_left') => $this->moveColumn(-1),
            $keybindings->matches($data, 'grid_right') => $this->moveColumn(1),
            $keybindings->matches($data, 'grid_next_page') => $this->goToPage($this->pageNumber + 1),
            $keybindings->matches($data, 'grid_previous_page') => $this->goToPage($this->pageNumber - 1),
            $keybindings->matches($data, 'grid_first_page') => $this->goToPage(1),
            $keybindings->matches($data, 'grid_last_page') => $this->goToPage($this->page->pages),
            $keybindings->matches($data, 'grid_sort') => $this->sortByColumn(),
            $keybindings->matches($data, 'grid_more_rows') => $this->cycleLimit(1),
            $keybindings->matches($data, 'grid_fewer_rows') => $this->cycleLimit(-1),
            $keybindings->matches($data, 'grid_reload') => $this->reload(),
            $keybindings->matches($data, 'grid_select') => $this->select(),
            $keybindings->matches($data, 'grid_filter') => $this->openFilters(),
            $this->multiSelect && $keybindings->matches($data, 'grid_tick') => $this->tick(),
            $this->multiSelect && $keybindings->matches($data, 'grid_tick_all') => $this->tickAll(),
            default => null,
        };
    }

    /**
     * The table, then a status line at the bottom of the rows.
     *
     * @return list<string>
     */
    public function render(RenderContext $context): array
    {
        $width = $context->getColumns();
        $height = max(2, $context->getRows());

        if (null === $this->page) {
            return [Draw::fg('No grid is opened.', Draw::DIM)];
        }

        // Before the error of the page: its filters may be what to fix
        if ($this->filtering) {
            return array_values(array_pad($this->filterForm->render(new RenderContext($width, $height)), $height, ''));
        }

        if (null !== $this->page->error) {
            $lines = [Draw::bold(Draw::fg('The grid could not be loaded.', Draw::RED)), ''];
            array_push($lines, ...array_map(static fn (string $line): string => Draw::fg($line, Draw::GRAY), Draw::wrap($this->page->error, $width)));

            return array_values(array_map(static fn (string $line): string => Draw::fit($line, $width), $lines));
        }

        $lines = array_pad($this->drawTable($width, $height - 1), $height - 1, '');
        $lines[] = $this->drawStatus($width);

        return array_values(array_map(static fn (string $line): string => Draw::fit($line, $width), $lines));
    }

    /**
     * @return array<string, string[]>
     */
    protected static function getDefaultKeybindings(): array
    {
        return [
            'grid_up' => [Key::UP, 'k'],
            'grid_down' => [Key::DOWN, 'j'],
            'grid_left' => [Key::LEFT, 'h'],
            'grid_right' => [Key::RIGHT, 'l'],
            'grid_next_page' => [Key::PAGE_DOWN, 'n', ']'],
            'grid_previous_page' => [Key::PAGE_UP, 'p', '['],
            'grid_first_page' => [Key::HOME],
            'grid_last_page' => [Key::END],
            'grid_sort' => ['s'],
            'grid_more_rows' => ['+', '='],
            'grid_fewer_rows' => ['-'],
            'grid_reload' => ['r'],
            'grid_select' => [Key::ENTER],
            'grid_filter' => ['f'],
            'grid_tick' => [Key::SPACE],
            'grid_tick_all' => ['a'],
        ];
    }

    // Actions

    /**
     * Ticks or unticks the row under the cursor, then moves to the next one.
     */
    private function tick(): void
    {
        if (null === $this->page || [] === $this->page->rows) {
            return;
        }

        if (isset($this->ticked[$this->rowCursor])) {
            unset($this->ticked[$this->rowCursor]);
        } else {
            $this->ticked[$this->rowCursor] = true;
        }

        $this->invalidate();

        // The last row stays under the cursor: the ticks are dropped with the page
        if ($this->rowCursor < count($this->page->rows) - 1) {
            $this->moveRow(1);
        }
    }

    /**
     * Ticks every row of the page, or none when they all are.
     */
    private function tickAll(): void
    {
        $count = count($this->page->rows ?? []);
        $this->ticked = count($this->ticked) === $count ? [] : array_fill_keys(range(0, max(0, $count - 1)), true);

        if (0 === $count) {
            $this->ticked = [];
        }

        $this->invalidate();
    }

    private function select(): void
    {
        if (null === $this->page || [] === $this->page->rows) {
            return;
        }

        $this->dispatch(new GridRowSelectEvent($this, $this->page, $this->rowCursor));
    }

    /**
     * @param bool $lastRow whether the cursor goes to the last row of the page instead of the first one
     */
    private function goToPage(int $page, bool $lastRow = false): void
    {
        if (null === $this->page) {
            return;
        }

        $page = min(max(1, $page), $this->page->pages);

        if ($page === $this->pageNumber) {
            return;
        }

        $this->pageNumber = $page;
        // reload() brings the cursor back within the rows of the page
        $this->rowCursor = $lastRow ? \PHP_INT_MAX : 0;
        $this->reload();
    }

    /**
     * Moves the cursor by a row, to the previous or next page past the edges of this one.
     */
    private function moveRow(int $delta): void
    {
        if (null === $this->page) {
            return;
        }

        $row = $this->rowCursor + $delta;

        if ($row < 0 && $this->pageNumber > 1) {
            $this->goToPage($this->pageNumber - 1, true);

            return;
        }

        if ($row >= count($this->page->rows) && $this->pageNumber < $this->page->pages) {
            $this->goToPage($this->pageNumber + 1);

            return;
        }

        $row = min(max(0, $row), max(0, count($this->page->rows) - 1));

        if ($row !== $this->rowCursor) {
            $this->rowCursor = $row;
            $this->invalidate();
            $this->dispatch(new GridRowChangeEvent($this, $this->page, $this->rowCursor));
        }
    }

    private function moveColumn(int $delta): void
    {
        if (null === $this->page) {
            return;
        }

        $this->columnCursor = min(max(0, $this->columnCursor + $delta), max(0, count($this->page->columns) - 1));
        $this->invalidate();
    }

    private function sortByColumn(): void
    {
        $column = $this->page?->columns[$this->columnCursor] ?? null;

        if (null === $column || !$column['sortable']) {
            return;
        }

        $direction = ($this->sorting ?? [])[$column['name']] ?? null;
        $this->sorting = [$column['name'] => 'asc' === $direction ? 'desc' : 'asc'];
        $this->pageNumber = 1;
        $this->rowCursor = 0;
        $this->reload();
    }

    private function cycleLimit(int $delta): void
    {
        if (null === $this->page) {
            return;
        }

        $limits = [] === $this->page->limits ? self::DEFAULT_LIMITS : $this->page->limits;
        sort($limits);
        $limits = array_values(array_unique($limits));
        $index = array_search($this->page->limit, $limits, true);
        $index = false === $index ? 0 : ($index + $delta + count($limits)) % count($limits);
        $this->limit = $limits[$index];
        $this->pageNumber = 1;
        $this->rowCursor = 0;
        $this->reload();
    }

    // Drawing

    /**
     * @return list<string>
     */
    private function drawTable(int $width, int $height): array
    {
        \assert(null !== $this->page);
        $page = $this->page;

        if ([] === $page->columns) {
            return [Draw::fg('This grid has no fields.', Draw::DIM)];
        }

        $mark = $this->multiSelect ? self::TICK_WIDTH : 0;
        $visible = $this->visibleColumns($page, $width - $mark);
        $focused = $this->isFocused();
        $header = [];

        foreach ($visible as $index => $columnWidth) {
            $column = $page->columns[$index];
            $direction = $page->sorting[$column['name']] ?? null;
            $label = $column['label'] . match ($direction) {
                'asc' => ' ▲',
                'desc' => ' ▼',
                default => '',
            };
            // Cut before styling and padded after, so that the underline stays under the label
            $label = Draw::cut($label, $columnWidth);
            $header[] = Draw::fit(match (true) {
                $focused && $index === $this->columnCursor => Draw::underline(Draw::bold(Draw::fg($label, Draw::ACCENT))),
                null !== $direction => Draw::bold(Draw::fg($label, Draw::ACCENT)),
                default => Draw::bold($label),
            }, $columnWidth);
        }

        $separator = Draw::fg(self::COLUMN_SEPARATOR, Draw::BORDER);
        $lines = [Draw::fit(str_repeat(' ', $mark) . implode($separator, $header), $width), Draw::rule($width)];

        if ([] === $page->rows) {
            $lines[] = Draw::fg('No results.', Draw::DIM);

            return $lines;
        }

        $count = count($page->rows);
        // The rows scroll to keep the cursor in sight, a line below them saying which ones are shown
        $shown = $count > $height - 2 ? max(1, $height - 3) : $count;
        $this->rowOffset = max(min($this->rowOffset, $this->rowCursor), $this->rowCursor - $shown + 1);
        $this->rowOffset = max(0, min($this->rowOffset, $count - $shown));

        foreach (array_slice($page->rows, $this->rowOffset, $shown, true) as $rowIndex => $row) {
            $cells = [];

            foreach ($visible as $index => $columnWidth) {
                $error = $page->getCellError($rowIndex, $index);
                $cells[] = null !== $error ? Draw::fg(Draw::fit('⚠ error', $columnWidth), Draw::RED) : Draw::fit($row[$index] ?? '', $columnWidth);
            }

            $tick = 0 === $mark ? '' : (isset($this->ticked[$rowIndex]) ? '✓ ' : '  ');

            if ($rowIndex !== $this->rowCursor) {
                $lines[] = Draw::fit(('' === trim($tick) ? $tick : Draw::bold(Draw::fg($tick, Draw::ACCENT))) . implode($separator, $cells), $width);

                continue;
            }

            // A colored separator would end up as a background in reverse video
            $line = Draw::fit($tick . implode(self::COLUMN_SEPARATOR, $cells), $width);
            $lines[] = $focused ? Draw::reverse($line) : Draw::bold($line);
        }

        if ($shown < $count) {
            $lines[] = Draw::fg(\sprintf('↕ rows %d–%d of %d on this page', $this->rowOffset + 1, $this->rowOffset + $shown, $count), Draw::DIM);
        }

        return $lines;
    }

    /**
     * The width of each column: its widest cell, its label included.
     *
     * @return list<int>
     */
    private function naturalWidths(GridPage $page): array
    {
        $widths = [];

        foreach ($page->columns as $index => $column) {
            $width = Draw::width($column['label']) + ($column['sortable'] ? 2 : 0);

            foreach ($page->rows as $rowIndex => $row) {
                $width = max($width, null !== $page->getCellError($rowIndex, $index) ? 7 : Draw::width($row[$index] ?? ''));
            }

            $widths[] = max(3, $width);
        }

        return $widths;
    }

    /**
     * The columns that fit in the width, scrolled to keep the cursor column in sight: each one up to a maximum
     * width first, then the space left goes to the ones cut.
     *
     * @return array<int, int> the width by column index
     */
    private function visibleColumns(GridPage $page, int $width): array
    {
        $natural = $this->naturalWidths($page);
        $widths = array_map(static fn (int $columnWidth): int => min(self::COLUMN_MAX_WIDTH, $columnWidth), $natural);
        $separator = Draw::width(self::COLUMN_SEPARATOR);
        $this->columnOffset = min($this->columnOffset, $this->columnCursor);

        while ($this->columnOffset < $this->columnCursor && array_sum(array_slice($widths, $this->columnOffset, $this->columnCursor - $this->columnOffset + 1)) + $separator * ($this->columnCursor - $this->columnOffset) > $width) {
            ++$this->columnOffset;
        }

        $visible = [];
        $used = 0;

        foreach ($widths as $index => $columnWidth) {
            if ($index < $this->columnOffset) {
                continue;
            }

            $available = $width - $used - ([] === $visible ? 0 : $separator);

            if ($available < 4) {
                break;
            }

            $visible[$index] = min($columnWidth, $available);
            $used += $visible[$index] + (1 === count($visible) ? 0 : $separator);
        }

        $spare = $width - $used;

        foreach ($visible as $index => $columnWidth) {
            $extra = min($spare, $natural[$index] - $columnWidth);

            if ($extra > 0) {
                $visible[$index] += $extra;
                $spare -= $extra;
            }
        }

        return $visible;
    }

    private function drawStatus(int $width): string
    {
        \assert(null !== $this->page);
        $page = $this->page;
        $hidden = count($page->columns) - count($this->visibleColumns($page, $width - ($this->multiSelect ? self::TICK_WIDTH : 0)));

        $left = Draw::fg(\sprintf('Page %d/%d', $page->page, $page->pages), Draw::GRAY)
            . Draw::fg(' · ', Draw::DIM) . Draw::fg(\sprintf('%d per page', $page->limit), Draw::GRAY);

        foreach ($page->sorting as $field => $direction) {
            $left .= Draw::fg(' · ', Draw::DIM) . Draw::fg(\sprintf('sorted by %s %s', $field, 'desc' === $direction ? '▼' : '▲'), Draw::GRAY);
        }

        if ([] !== $page->criteria) {
            $left .= Draw::fg(' · ', Draw::DIM) . Draw::bold(Draw::fg(\sprintf('filtered by %s', implode(', ', array_keys($page->criteria))), Draw::ACCENT));
        }

        if ([] !== $this->ticked) {
            $left .= Draw::fg(' · ', Draw::DIM) . Draw::bold(Draw::fg(\sprintf('%d selected', count($this->ticked)), Draw::ACCENT));
        }

        $right = $hidden > 0 ? Draw::fg(\sprintf('%d more %s →', $hidden, 1 === $hidden ? 'column' : 'columns'), Draw::DIM) : '';

        if ([] !== $page->cellErrors) {
            $right = Draw::fg('⚠ some cells could not be rendered', Draw::YELLOW) . ('' === $right ? '' : '  ' . $right);
        }

        return Draw::spread($left, $right, $width);
    }
}
