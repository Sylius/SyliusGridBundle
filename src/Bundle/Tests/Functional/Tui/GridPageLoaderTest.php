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

use App\Story\AppStory;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Tui\GridPageLoader;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class GridPageLoaderTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private GridPageLoader $loader;

    protected function setUp(): void
    {
        self::bootKernel();
        AppStory::load();

        /** @var GridPageLoader $loader */
        $loader = self::getContainer()->get('sylius_grid.tui.page_loader');
        $this->loader = $loader;
    }

    #[Test]
    public function it_lists_the_codes_of_the_grids(): void
    {
        $codes = $this->loader->getGridCodes();

        self::assertContains('app_author', $codes);
        self::assertContains('app_book', $codes);
        self::assertContains('app_board_game', $codes);
        self::assertSame(array_values(array_unique($codes)), $codes);
    }

    #[Test]
    public function it_loads_the_first_page_of_a_grid_as_text(): void
    {
        $page = $this->loader->load('app_book');

        self::assertNull($page->error);
        self::assertSame('doctrine/orm', $page->driver);
        self::assertSame(['title' => 'asc'], $page->sorting);
        self::assertSame(103, $page->total);
        self::assertSame(1, $page->page);
        self::assertSame(11, $page->pages);
        self::assertSame(10, $page->limit);
        self::assertCount(10, $page->rows);
        self::assertSame('Title', $page->columns[0]['label']);
        self::assertTrue($page->columns[0]['sortable']);
        self::assertSame(['A STUDY IN SCARLET', 'BOOK 1', 'BOOK 10'], array_column(array_slice($page->rows, 0, 3), 0));
    }

    #[Test]
    public function it_loads_a_page_with_a_limit_and_a_sorting(): void
    {
        $page = $this->loader->load('app_book', 2, 15, ['title' => 'desc']);

        self::assertSame(2, $page->page);
        self::assertSame(7, $page->pages);
        self::assertCount(15, $page->rows);
        self::assertSame(['title' => 'desc'], $page->sorting);
        self::assertSame('BOOK 87', $page->rows[0][0]);
    }

    #[Test]
    public function it_keeps_the_page_within_the_pages_of_the_grid(): void
    {
        $page = $this->loader->load('app_book', 99);

        self::assertSame(11, $page->page);
        self::assertCount(3, $page->rows);
    }

    #[Test]
    public function it_returns_the_error_of_a_grid_that_cannot_be_loaded(): void
    {
        $page = $this->loader->load('app_unknown');

        self::assertSame('Grid "app_unknown" does not exist.', $page->error);
        self::assertSame([], $page->rows);
    }
}
