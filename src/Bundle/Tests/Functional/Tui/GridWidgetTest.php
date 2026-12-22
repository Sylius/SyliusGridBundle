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

namespace Sylius\Bundle\GridBundle\Tests\Functional\Tui;

use App\Entity\Book;
use App\Story\AppStory;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Tui\Event\GridRowChangeEvent;
use Sylius\Component\Grid\Tui\Event\GridRowSelectEvent;
use Sylius\Component\Grid\Tui\GridPageLoader;
use Sylius\Component\Grid\Tui\Widget\GridWidget;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Terminal\ScreenBuffer;
use Symfony\Component\Tui\Terminal\VirtualTerminal;
use Symfony\Component\Tui\Tui;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * The grid widget on its own in a terminal interface, the way another interface reuses it.
 */
final class GridWidgetTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private VirtualTerminal $terminal;

    private Tui $tui;

    private GridWidget $widget;

    protected function setUp(): void
    {
        if (!class_exists(Tui::class)) {
            self::markTestSkipped('The symfony/tui package is not installed.');
        }

        self::bootKernel();
        AppStory::load();

        /** @var GridPageLoader $loader */
        $loader = self::getContainer()->get('sylius_grid.tui.page_loader');

        $this->terminal = new VirtualTerminal(100, 16);
        $this->tui = new Tui(terminal: $this->terminal);
        $this->widget = new GridWidget($loader);
        $this->tui->add($this->widget);
        $this->tui->setFocus($this->widget);
        $this->tui->start();
    }

    protected function tearDown(): void
    {
        if (isset($this->tui)) {
            $this->tui->stop();
        }

        parent::tearDown();
    }

    #[Test]
    public function it_renders_the_rows_of_a_grid(): void
    {
        $this->widget->open('app_book');

        $screen = $this->render();

        self::assertStringContainsString('Title ▲', $screen);
        self::assertStringContainsString('A STUDY IN SCARLET', $screen);
        self::assertStringContainsString('Page 1/11 · 10 per page · sorted by title ▲', $screen);
    }

    #[Test]
    public function it_gives_the_object_of_the_selected_row(): void
    {
        $this->widget->open('app_book');
        $this->tui->handleInput("\e[B");

        self::assertSame(1, $this->widget->getSelectedIndex());
        self::assertInstanceOf(Book::class, $this->widget->getSelectedItem());
        self::assertSame('Book 1', $this->widget->getSelectedItem()->getTitle());
    }

    #[Test]
    public function it_dispatches_the_choice_and_the_moves_of_the_rows(): void
    {
        /** @var list<string> $events */
        $events = [];
        $this->widget
            ->onSelect(function (GridRowSelectEvent $event) use (&$events): void {
                $item = $event->getItem();
                $events[] = 'select ' . ($item instanceof Book ? $item->getTitle() : '?');
            })
            ->onRowChange(function (GridRowChangeEvent $event) use (&$events): void {
                $events[] = \sprintf('change %d/%d', $event->getPage()->page, $event->getRowIndex());
            })
        ;

        $this->widget->open('app_book');
        $this->tui->handleInput("\e[B");
        $this->tui->handleInput("\r");
        $this->tui->handleInput('n');

        self::assertSame(['change 1/0', 'change 1/1', 'select Book 1', 'change 2/0'], $events);
    }

    #[Test]
    public function it_lets_the_keys_be_rebound(): void
    {
        $this->widget->setKeybindings(new Keybindings(['grid_next_page' => ['f']]));
        $this->widget->open('app_book');

        $this->tui->handleInput('n');
        self::assertSame(1, $this->widget->getPage()?->page);

        $this->tui->handleInput('f');
        self::assertSame(2, $this->widget->getPage()?->page);
    }

    #[Test]
    public function it_filters_with_criteria_given_by_another_interface(): void
    {
        $this->widget->open('app_book');
        $this->widget->setCriteria(['state' => ['published', 'unpublished']]);

        self::assertSame(2, $this->widget->getPage()?->total);
        self::assertSame(['state' => ['published', 'unpublished']], $this->widget->getCriteria());

        $this->widget->setCriteria(null);

        self::assertSame(103, $this->widget->getPage()?->total);
    }

    #[Test]
    public function it_takes_every_key_while_its_filters_are_typed(): void
    {
        $this->widget->open('app_book');
        $this->tui->handleInput('f');

        self::assertTrue($this->widget->isFiltering());

        // "n" and "s" are typed in the value of the title, not a next page nor a sorting
        $this->tui->handleInput("\e[B");
        $this->tui->handleInput('Lost');
        $this->tui->handleInput("\r");

        self::assertFalse($this->widget->isFiltering());
        self::assertSame(['title' => ['value' => 'Lost']], $this->widget->getCriteria());
        self::assertSame(1, $this->widget->getPage()?->total);
    }

    #[Test]
    public function it_ticks_rows_for_an_action_on_several(): void
    {
        $this->widget->setMultiSelect(true);
        $this->widget->open('app_book');

        // Space ticks a row and moves to the next one, "a" ticks the whole page
        $this->tui->handleInput(' ');
        $this->tui->handleInput("\e[B");
        $this->tui->handleInput(' ');

        $titles = array_map(static fn (mixed $book): ?string => $book instanceof Book ? $book->getTitle() : null, $this->widget->getSelectedItems());
        self::assertSame(['A Study in Scarlet', 'Book 10'], $titles);
        self::assertStringContainsString('✓ A STUDY IN SCARLET', $this->render());
        self::assertStringContainsString('2 selected', $this->render());

        $this->tui->handleInput('a');
        self::assertCount(10, $this->widget->getSelectedItems());

        $this->tui->handleInput('a');
        self::assertSame([], $this->widget->getSelectedItems());

        // The ticks are those of the page: loading another one drops them
        $this->tui->handleInput(' ');
        $this->tui->handleInput('n');
        self::assertSame([], $this->widget->getSelectedItems());
    }

    #[Test]
    public function it_ticks_nothing_unless_asked(): void
    {
        $this->widget->open('app_book');
        $this->tui->handleInput(' ');

        self::assertSame([], $this->widget->getSelectedItems());
        self::assertStringNotContainsString('✓', $this->render());
    }

    #[Test]
    public function it_dispatches_the_move_to_the_next_row_after_a_tick(): void
    {
        /** @var list<int> $rows */
        $rows = [];
        $this->widget->setMultiSelect(true);
        $this->widget->open('app_book');
        $this->widget->onRowChange(function (GridRowChangeEvent $event) use (&$rows): void {
            $rows[] = $event->getRowIndex();
        });

        $this->tui->handleInput(' ');

        self::assertSame([1], $rows);
    }

    #[Test]
    public function it_shows_the_changes_made_elsewhere_when_reloaded(): void
    {
        $this->widget->open('app_book');

        /** @var Connection $connection */
        $connection = self::getContainer()->get('doctrine.dbal.default_connection');
        $connection->executeStatement("UPDATE app_book SET title = 'A Changed Title' WHERE title = 'A Study in Scarlet'");
        $this->tui->handleInput('r');

        self::assertSame('A CHANGED TITLE', $this->widget->getPage()?->rows[0][0]);
    }

    #[Test]
    public function it_shows_its_filters_over_the_error_of_the_page(): void
    {
        $this->widget->open('app_book');
        $this->widget->setCriteria(['title' => ['type' => 'unknown', 'value' => 'a']]);
        self::assertStringContainsString('The grid could not be loaded.', $this->render());

        $this->tui->handleInput('f');

        self::assertStringContainsString('Filters', $this->render());
        self::assertStringNotContainsString('The grid could not be loaded.', $this->render());
    }

    private function render(): string
    {
        $this->tui->requestRender(true);
        $this->tui->processRender();
        $screen = new ScreenBuffer(100, 16);
        $screen->write($this->terminal->getOutput());

        return $screen->getScreen();
    }
}
