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
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\GridFilters;
use Sylius\Component\Grid\Tui\GridPageLoader;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class GridFiltersTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private GridFilters $filters;

    private GridPageLoader $loader;

    protected function setUp(): void
    {
        self::bootKernel();
        AppStory::load();

        /** @var GridFilters $filters */
        $filters = self::getContainer()->get('sylius_grid.tui.filters');
        $this->filters = $filters;

        /** @var GridPageLoader $loader */
        $loader = self::getContainer()->get('sylius_grid.tui.page_loader');
        $this->loader = $loader;
    }

    #[Test]
    public function it_reads_the_inputs_from_the_forms_of_the_filters(): void
    {
        $inputs = $this->inputsByKey($this->loader->getFilterInputs('app_book'));

        self::assertSame(['title.type', 'title.value', 'author', 'nationality', 'currencyCode.type', 'currencyCode.value', 'state'], array_keys($inputs));

        self::assertSame(FormInput::CHOICE, $inputs['title.type']->kind);
        self::assertSame('Title', $inputs['title.type']->groupLabel);
        self::assertContains(['label' => 'Starts with', 'value' => 'starts_with'], $inputs['title.type']->choices);
        self::assertSame(FormInput::TEXT, $inputs['title.value']->kind);

        // An entity filter, a custom one and a select one are choices of their own
        self::assertTrue($inputs['author']->multiple);
        self::assertCount(22, $inputs['author']->choices);
        self::assertSame(['American', 'English'], array_column($inputs['nationality']->choices, 'label'));
        self::assertSame(['initial', 'published', 'unpublished'], array_column($inputs['state']->choices, 'value'));
    }

    #[Test]
    public function it_fills_the_inputs_with_the_criteria(): void
    {
        $inputs = $this->inputsByKey($this->loader->getFilterInputs('app_book', [
            'title' => ['type' => 'starts_with', 'value' => 'Book'],
            'state' => ['published'],
        ]));

        self::assertSame('starts_with', $inputs['title.type']->value);
        self::assertSame('Book', $inputs['title.value']->value);
        self::assertSame(['published'], $inputs['state']->value);
    }

    #[Test]
    public function it_reads_the_nested_fields_of_any_filter(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book_by_dates', 'doctrine/orm', ['class' => Book::class]);
        $grid->addFilter(Filter::fromNameAndType('createdAt', 'date'));
        $grid->addFilter(Filter::fromNameAndType('enabled', 'boolean'));
        $grid->addFilter(Filter::fromNameAndType('publishedAt', 'exists'));

        $inputs = $this->inputsByKey($this->filters->getInputs($grid, ['createdAt' => ['from' => ['date' => '2024-01-02']]]));

        self::assertSame(['createdAt.from.date', 'createdAt.from.time', 'createdAt.to.date', 'createdAt.to.time', 'enabled', 'publishedAt'], array_keys($inputs));
        self::assertSame('From › Date', $inputs['createdAt.from.date']->label);
        self::assertSame('2024-01-02', $inputs['createdAt.from.date']->value);
        self::assertSame(['Yes', 'No'], array_column($inputs['enabled']->choices, 'label'));
        self::assertSame(FormInput::CHOICE, $inputs['publishedAt']->kind);
    }

    #[Test]
    public function it_turns_the_values_into_criteria_without_the_empty_ones(): void
    {
        $inputs = $this->loader->getFilterInputs('app_book');

        self::assertSame([], $this->loader->toCriteria($inputs, []));
        self::assertSame(
            ['title' => ['type' => 'contains', 'value' => 'Jur'], 'state' => ['initial', 'published']],
            $this->loader->toCriteria($inputs, ['title.type' => 'contains', 'title.value' => 'Jur', 'state' => ['initial', 'published']]),
        );
        // An operator alone filters nothing, unless it needs no value
        self::assertSame([], $this->loader->toCriteria($inputs, ['title.type' => 'contains']));
        self::assertSame(['title' => ['type' => 'not_empty']], $this->loader->toCriteria($inputs, ['title.type' => 'not_empty']));
    }

    #[Test]
    public function it_loads_a_page_with_the_criteria(): void
    {
        $page = $this->loader->load('app_book', criteria: ['title' => ['type' => 'contains', 'value' => 'jura']]);

        self::assertSame(1, $page->total);
        self::assertSame('JURASSIC PARK', $page->rows[0][0]);
        self::assertSame(['title' => ['type' => 'contains', 'value' => 'jura']], $page->criteria);
        self::assertTrue($page->filterable);

        $page = $this->loader->load('app_book', criteria: ['state' => ['published', 'unpublished']]);

        self::assertSame(['JURASSIC PARK', 'THE LOST WORLD'], array_column($page->rows, 0));
    }

    #[Test]
    public function it_keeps_the_default_criteria_of_the_filters_left_as_they_are(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book_with_defaults', 'doctrine/orm', ['class' => Book::class]);

        foreach (['archivedAt' => ['exists', false], 'publishedAt' => ['exists', true], 'title' => ['string', 'shirt']] as $name => [$type, $default]) {
            $filter = Filter::fromNameAndType($name, $type);
            $filter->setCriteria($default);
            $grid->addFilter($filter);
        }

        $inputs = $this->filters->getInputs($grid, $this->filters->getDefaultCriteria($grid));

        self::assertSame(['archivedAt' => '0', 'publishedAt' => '1', 'title' => ['value' => 'shirt']], $this->filters->toCriteria($inputs, []));
    }

    #[Test]
    public function it_keeps_a_field_named_type_that_is_not_an_operator(): void
    {
        $inputs = [new FormInput('delivery', 'Delivery', ['delivery', 'type'], 'Type', FormInput::CHOICE, '')];

        self::assertSame(['delivery' => ['type' => 'express']], $this->filters->toCriteria($inputs, ['delivery.type' => 'express']));
    }

    /**
     * @param list<FormInput> $inputs
     *
     * @return array<string, FormInput>
     */
    private function inputsByKey(array $inputs): array
    {
        return array_combine(array_map(static fn (FormInput $input): string => $input->getKey(), $inputs), $inputs);
    }
}
