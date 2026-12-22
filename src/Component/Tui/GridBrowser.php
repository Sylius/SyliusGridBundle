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

use Sylius\Component\Grid\Tui\Event\MenuSelectEvent;
use Sylius\Component\Grid\Tui\Widget\GridWidget;
use Sylius\Component\Grid\Tui\Widget\MenuWidget;
use Symfony\Component\Tui\Ansi\ScreenBufferHtmlRenderer;
use Symfony\Component\Tui\Event\InputEvent;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Terminal\ScreenBuffer;
use Symfony\Component\Tui\Terminal\TerminalInterface;
use Symfony\Component\Tui\Terminal\VirtualTerminal;
use Symfony\Component\Tui\Tui;

/**
 * The grids in the terminal: a menu of the grids on the left, the grid widget of the opened one on the right,
 * and the properties of the object of a row when it is chosen.
 *
 * @experimental
 */
final class GridBrowser implements GridBrowserInterface
{
    private const FOCUS_GRIDS = 'grids';

    private const FOCUS_DATA = 'data';

    private const SIDEBAR_MIN_WIDTH = 24;

    private const SIDEBAR_MAX_WIDTH = 40;

    private const MAIN_MIN_WIDTH = 10;

    private string $focus = self::FOCUS_GRIDS;

    private bool $detail = false;

    /** The first line shown of the object of a row, and the number of lines shown at once */
    private int $detailOffset = 0;

    private int $detailHeight = 1;

    private readonly MenuWidget $menu;

    private readonly GridWidget $grid;

    private Tui $tui;

    private Screen $screen;

    private readonly Keybindings $keybindings;

    public function __construct(
        GridPageLoaderInterface $loader,
        private readonly ObjectPropertiesInterface $objectProperties = new ObjectProperties(),
    ) {
        $codes = $loader->getGridCodes();
        $this->keybindings = new Keybindings();
        $this->grid = new GridWidget($loader);
        $this->menu = (new MenuWidget(array_combine($codes, $codes)))->setFocused(true);
        $this->menu->onSelect(function (MenuSelectEvent $event): void {
            $this->open($event->getValue());
        });
        $this->grid->onSelect(function (): void {
            $this->detail = true;
            $this->detailOffset = 0;
        });
        $this->grid->onRowChange(function (): void {
            $this->detailOffset = 0;
        });
    }

    public function run(?string $code = null, ?TerminalInterface $terminal = null): void
    {
        $this->start($terminal);

        if (null !== $code) {
            $this->open($code);
        }

        $this->tui->run();
    }

    public function snapshot(int $columns, int $rows, ?string $code = null, array $keys = [], bool $html = false): string
    {
        $terminal = new VirtualTerminal($columns, $rows);
        $this->start($terminal);

        if (null !== $code) {
            $this->open($code);
        }

        foreach ($keys as $key) {
            $this->tui->handleInput($key);
        }

        $this->tui->requestRender(true);
        $this->tui->processRender();
        $screen = new ScreenBuffer($columns, $rows);
        $screen->write($terminal->getOutput());
        $this->tui->stop();

        return $html ? (new ScreenBufferHtmlRenderer())->convert($screen) : $screen->getScreen();
    }

    private function start(?TerminalInterface $terminal): void
    {
        $this->tui = null === $terminal ? new Tui(keybindings: $this->keybindings) : new Tui(terminal: $terminal, keybindings: $this->keybindings);
        $this->screen = new Screen($this->draw(...));
        $this->tui->add($this->screen);
        $this->tui->addListener(function (InputEvent $event): void {
            $event->stopPropagation();
            $this->input($event->getData());
            $this->screen->invalidate();
            $this->tui->requestRender();
        });
    }

    // Keys

    private function input(string $data): void
    {
        $parser = $this->keybindings->getParser();

        if ($parser->isKeyRelease($data)) {
            return;
        }

        $key = $parser->parse($data)['key'] ?? null;
        $text = '' !== $data && !preg_match('/[\x00-\x1F\x7F]/', $data) ? $data : $parser->decodePrintable($data);

        if ('ctrl+c' === $key) {
            $this->tui->stop();

            return;
        }

        // A filter of the menu or the filters of the grid take every key, their letters being typed
        if (self::FOCUS_GRIDS === $this->focus && $this->menu->isFiltering()) {
            $this->menu->handleInput($data);

            return;
        }

        if (self::FOCUS_DATA === $this->focus && $this->grid->isFiltering()) {
            $this->grid->handleInput($data);

            return;
        }

        if ('q' === $text) {
            $this->tui->stop();

            return;
        }

        if ('tab' === $key || 'shift+tab' === $key) {
            $this->focus(self::FOCUS_GRIDS === $this->focus && null !== $this->grid->getPage() ? self::FOCUS_DATA : self::FOCUS_GRIDS);

            return;
        }

        if (self::FOCUS_GRIDS === $this->focus) {
            $this->menu->handleInput($data);

            return;
        }

        if ($this->detail) {
            match (true) {
                // The rows stay at hand: up and down show the previous and next ones
                'up' === $key, 'down' === $key, 'k' === $text, 'j' === $text => $this->grid->handleInput($data),
                // scrollDetail() brings the offset back within the lines
                'page_down' === $key => $this->detailOffset += $this->detailHeight,
                'page_up' === $key => $this->detailOffset = max(0, $this->detailOffset - $this->detailHeight),
                'escape' === $key, 'enter' === $key, 'space' === $key, ' ' === $text => $this->detail = false,
                default => null,
            };

            return;
        }

        if ('escape' === $key) {
            $this->focus(self::FOCUS_GRIDS);

            return;
        }

        $this->grid->handleInput($data);
    }

    // Actions

    private function open(string $code): void
    {
        $this->detail = false;
        $this->grid->open($code);
        $this->menu->setCurrent($code);
        $this->focus(self::FOCUS_DATA);
    }

    private function focus(string $focus): void
    {
        $this->focus = $focus;
        $this->menu->setFocused(self::FOCUS_GRIDS === $focus);
        $this->grid->setFocused(self::FOCUS_DATA === $focus);
    }

    // Drawing

    /**
     * @return list<string>
     */
    private function draw(int $columns, int $rows): array
    {
        $bodyHeight = max(3, $rows - 2);
        $sidebarWidth = min(self::SIDEBAR_MAX_WIDTH, max(self::SIDEBAR_MIN_WIDTH, intdiv($columns, 4)));
        $mainWidth = $columns - $sidebarWidth - 1;
        $lines = [$this->drawHeader($columns)];

        if ($mainWidth >= self::MAIN_MIN_WIDTH) {
            array_push($lines, ...Draw::columns(
                [$this->drawMenu($sidebarWidth, $bodyHeight), $this->drawMain($mainWidth, $bodyHeight)],
                [$sidebarWidth, $mainWidth],
            ));
        } else {
            // Too narrow for both: the focused one alone
            $width = max(self::MAIN_MIN_WIDTH, $columns);
            array_push($lines, ...(self::FOCUS_GRIDS === $this->focus ? $this->drawMenu($width, $bodyHeight) : $this->drawMain($width, $bodyHeight)));
        }

        $lines[] = ' ' . Draw::fit($this->drawKeys(), max(0, $columns - 1));

        return array_map(static fn (string $line): string => Draw::cut($line, $columns), array_slice($lines, 0, $rows));
    }

    /**
     * @return list<string>
     */
    private function drawMenu(int $width, int $height): array
    {
        $menu = array_values($this->menu->render(new RenderContext($width - 4, $height - 2)));

        return Draw::box($menu, $width, $height, \sprintf('Grids %s', Draw::fg((string) $this->menu->count(), Draw::DIM)), self::FOCUS_GRIDS === $this->focus);
    }

    private function drawHeader(int $width): string
    {
        $page = $this->grid->getPage();
        $left = Draw::badge('Sylius Grid', Draw::ACCENT);
        $right = '';

        if (null !== $page) {
            $left .= ' ' . Draw::bold($page->code) . ('' === $page->driver ? '' : Draw::fg(' · ' . $page->driver, Draw::DIM));

            if (null === $page->error) {
                $right = Draw::fg(\sprintf('%d %s', $page->total, 1 === $page->total ? 'row' : 'rows'), Draw::GRAY) . ' ';
            }
        } else {
            $left .= Draw::fg(\sprintf(' %d grids', count($this->menu->getItems())), Draw::GRAY);
        }

        return Draw::spread($left, $right, $width);
    }

    /**
     * @return list<string>
     */
    private function drawMain(int $width, int $height): array
    {
        $focused = self::FOCUS_DATA === $this->focus;
        $inner = $width - 4;
        $page = $this->grid->getPage();

        if (null === $page) {
            return Draw::box($this->drawWelcome($inner), $width, $height, 'Data', $focused);
        }

        if ($this->detail && null === $page->error && [] !== $page->rows) {
            $item = $this->grid->getSelectedItem();
            $title = \sprintf('%s · row %d', $page->code, ($page->page - 1) * $page->limit + $this->grid->getSelectedIndex() + 1);
            $lines = [Draw::fg(get_debug_type($item), Draw::GRAY), ''];
            array_push($lines, ...Draw::properties($this->objectProperties->toText($item), $inner));

            return Draw::box($this->scrollDetail($lines, $height - 2), $width, $height, $title, $focused);
        }

        return Draw::box(array_values($this->grid->render(new RenderContext($inner, $height - 2))), $width, $height, $page->code, $focused);
    }

    /**
     * The lines of the object that fit in the height, a last one saying which ones are shown when some do not.
     *
     * @param list<string> $lines
     *
     * @return list<string>
     */
    private function scrollDetail(array $lines, int $height): array
    {
        $count = count($lines);

        if ($count <= $height) {
            $this->detailOffset = 0;

            return $lines;
        }

        $this->detailHeight = max(1, $height - 1);
        $this->detailOffset = min($this->detailOffset, $count - $this->detailHeight);
        $shown = array_slice($lines, $this->detailOffset, $this->detailHeight);
        $shown[] = Draw::fg(\sprintf('↕ lines %d–%d of %d', $this->detailOffset + 1, $this->detailOffset + count($shown), $count), Draw::DIM);

        return $shown;
    }

    /**
     * @return list<string>
     */
    private function drawWelcome(int $width): array
    {
        $lines = [
            '',
            Draw::bold('Pick a grid on the left to browse its data.'),
            '',
            Draw::keys(['↑↓' => 'move', 'enter' => 'open', '/' => 'filter the grids']),
            '',
            Draw::fg('Then, in the data:', Draw::GRAY),
            Draw::keys(['↑↓←→' => 'move', 'n p' => 'next / previous page', 's' => 'sort by the column', 'f' => 'filter']),
            Draw::keys(['+ -' => 'rows per page', 'enter' => 'the object of the row', 'tab' => 'back to the grids']),
        ];

        return array_map(static fn (string $line): string => Draw::fit($line, $width), $lines);
    }

    private function drawKeys(): string
    {
        return match (true) {
            self::FOCUS_GRIDS === $this->focus && $this->menu->isFiltering() => Draw::keys($this->menu->getHelp()),
            self::FOCUS_GRIDS === $this->focus => Draw::keys($this->menu->getHelp() + (null !== $this->grid->getPage() ? ['tab' => 'data'] : []) + ['q' => 'quit']),
            $this->detail => Draw::keys(['↑↓' => 'previous / next row', 'pgup pgdn' => 'scroll', 'esc' => 'back to the table', 'q' => 'quit']),
            $this->grid->isFiltering() => Draw::keys($this->grid->getHelp()),
            default => Draw::keys(['enter' => 'object'] + $this->grid->getHelp() + ['tab' => 'grids', 'q' => 'quit']),
        };
    }
}
