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

namespace Sylius\Bundle\GridBundle\Tests\Functional\Command;

use App\Story\AppStory;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Tui\Tui;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class GridTuiCommandTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private CommandTester $tester;

    protected function setUp(): void
    {
        if (!class_exists(Tui::class)) {
            self::markTestSkipped('The symfony/tui package is not installed.');
        }

        $this->tester = new CommandTester((new Application(self::bootKernel()))->find('sylius:grid:tui'));
        AppStory::load();
    }

    #[Test]
    public function it_lists_the_grids_until_one_is_opened(): void
    {
        $this->tester->execute(['--snapshot' => null, '--size' => '120x20']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('Pick a grid on the left to browse its data.', $display);
        self::assertStringContainsString('app_author', $display);
        self::assertStringContainsString('app_book', $display);
    }

    #[Test]
    public function it_shows_the_data_of_a_grid(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('app_book · doctrine/orm', $display);
        self::assertStringContainsString('103 rows', $display);
        self::assertStringContainsString('Title ▲', $display);
        self::assertStringContainsString('A STUDY IN SCARLET', $display);
        self::assertStringContainsString('Page 1/11 · 10 per page · sorted by title ▲', $display);
    }

    #[Test]
    public function it_sorts_and_paginates_the_data_with_the_keys(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 's,n']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('Title ▼', $display);
        self::assertStringContainsString('Page 2/11 · 10 per page · sorted by title ▼', $display);
    }

    #[Test]
    public function it_shows_the_object_of_a_row(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 'enter']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('app_book · row 1', $display);
        self::assertStringContainsString('App\Entity\Book', $display);
        self::assertMatchesRegularExpression('/title\s+A Study in Scarlet/', $display);
        self::assertMatchesRegularExpression('/author\s+John Watson/', $display);
        self::assertMatchesRegularExpression('/state\s+\w+/', $display);
    }

    #[Test]
    public function it_shows_the_next_object_from_the_object_of_a_row(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 'enter,down']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('app_book · row 2', $display);
        self::assertMatchesRegularExpression('/title\s+Book 1\s/', $display);
    }

    #[Test]
    public function it_shows_the_form_of_the_filters(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 'f,right,down,Jur']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('Filters', $display);
        self::assertMatchesRegularExpression('/Title › Type\s+Contains/', $display);
        self::assertMatchesRegularExpression('/› Value\s+Jur/', $display);
        self::assertStringContainsString('?criteria[title][type]=contains&criteria[title][value]=Jur', $display);
    }

    #[Test]
    public function it_filters_the_data_of_a_grid(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 'f,down,Jur,enter']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('1 row', $display);
        self::assertStringContainsString('JURASSIC PARK', $display);
        self::assertStringNotContainsString('A STUDY IN SCARLET', $display);
        self::assertStringContainsString('filtered by title', $display);
    }

    #[Test]
    public function it_cancels_the_filters(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x20', '--keys' => 'f,down,Jur,escape']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('103 rows', $display);
        self::assertStringNotContainsString('filtered by', $display);
    }

    #[Test]
    public function it_filters_the_grids(): void
    {
        $this->tester->execute(['--snapshot' => null, '--size' => '120x20', '--keys' => '/,board,enter,enter']);

        $display = $this->tester->getDisplay();

        self::assertStringContainsString('app_board_game · doctrine/orm', $display);
        self::assertStringNotContainsString('app_author', $display);
    }

    #[Test]
    public function it_needs_an_interactive_terminal_without_snapshot(): void
    {
        $this->tester->execute(['grid' => 'app_book'], ['interactive' => false]);

        self::assertSame(Command::FAILURE, $this->tester->getStatusCode());
        self::assertStringContainsString('needs an interactive terminal', $this->tester->getDisplay());
    }

    #[Test]
    public function it_shows_the_focused_part_alone_in_a_narrow_terminal(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '30x10']);
        self::assertStringContainsString('A STUDY', $this->tester->getDisplay());
        self::assertStringNotContainsString('app_author', $this->tester->getDisplay());

        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '30x10', '--keys' => 'tab']);
        self::assertStringContainsString('app_book', $this->tester->getDisplay());
        self::assertStringNotContainsString('A STUDY', $this->tester->getDisplay());
    }

    #[Test]
    public function it_scrolls_the_object_of_a_row_that_does_not_fit(): void
    {
        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x9', '--keys' => 'enter']);
        self::assertStringContainsString('App\Entity\Book', $this->tester->getDisplay());
        self::assertStringContainsString('↕ lines 1–4 of', $this->tester->getDisplay());

        $this->tester->execute(['grid' => 'app_book', '--snapshot' => null, '--size' => '120x9', '--keys' => 'enter,page_down']);
        self::assertStringNotContainsString('App\Entity\Book', $this->tester->getDisplay());
        self::assertStringNotContainsString('↕ lines 1–', $this->tester->getDisplay());
    }

    #[Test]
    public function it_fails_when_the_snapshot_cannot_be_written(): void
    {
        $this->tester->execute(['--snapshot' => '/no/such/directory/screen.txt']);

        self::assertSame(Command::FAILURE, $this->tester->getStatusCode());
        self::assertStringContainsString('could not be written', $this->tester->getDisplay());
    }
}
