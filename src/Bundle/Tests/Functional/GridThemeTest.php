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

namespace Sylius\Bundle\GridBundle\Tests\Functional;

use App\Story\AppStory;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Definition\Action;
use Sylius\Component\Grid\Definition\ActionGroup;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Theme\GridThemeEngine;
use Sylius\Component\Grid\View\GridView;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * The book grid rendered with "sylius_grid_render" only: every part of the page comes from the themes of the bundle,
 * except the filter and action templates configured in "sylius_grid.templates", which take precedence over them.
 */
final class GridThemeTest extends WebTestCase
{
    use Factories;
    use InteractsWithLiveComponents;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        AppStory::load();
    }

    #[Test]
    public function it_renders_a_grid_with_the_default_theme(): void
    {
        $crawler = $this->client->request('GET', '/themed/books');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-test-grid="app_book"] table.sylius-grid__table');
        self::assertCount(10, $crawler->filter('[data-test-grid-table-body] tr'));
        // The grid is sorted by title by default (see SortByTitleBookGridMutator) and has an author field (see AddAuthorFieldBookGridMutator)
        self::assertSame(['Title ↑', 'Nationality', 'Currency', 'Author', 'Actions'], $crawler->filter('thead th')->each(
            static fn (Crawler $header): string => trim($header->text()),
        ));
    }

    #[Test]
    public function it_renders_the_filters_with_their_configured_templates(): void
    {
        $crawler = $this->client->request('GET', '/themed/books');

        self::assertSelectorExists('form[data-test-filters-form][method="get"] [name="criteria[title][value]"]');
        self::assertSelectorExists('form[data-test-filters-form] [name="criteria[state][]"]');
        self::assertSame('?', $crawler->filter('[data-test-reset]')->attr('href'));
    }

    #[Test]
    public function it_filters_the_grid_from_the_filters_form(): void
    {
        $crawler = $this->client->request('GET', '/themed/books');

        $crawler = $this->client->submit($crawler->filter('[data-test-filter]')->form([
            'criteria[title][value]' => 'Jurassic Park',
        ]));

        self::assertSame(['JURASSIC PARK'], $this->getTitles($crawler));
    }

    #[Test]
    public function it_sorts_the_grid_from_the_column_headers(): void
    {
        $crawler = $this->client->request('GET', '/themed/books');

        $link = $crawler->filter('[data-test-header="nationality"] a');
        self::assertSame('?sorting%5Bnationality%5D=asc', $link->attr('href'));

        $crawler = $this->client->click($link->link());

        self::assertSame('ascending', $crawler->filter('[data-test-header="nationality"]')->attr('aria-sort'));
        self::assertSame('?sorting%5Bnationality%5D=desc', $crawler->filter('[data-test-header="nationality"] a')->attr('href'));
    }

    #[Test]
    public function it_paginates_the_grid_and_keeps_the_query(): void
    {
        $crawler = $this->client->request('GET', '/themed/books?limit=5&sorting[nationality]=asc');

        self::assertCount(5, $this->getTitles($crawler));
        self::assertSelectorTextSame('[data-test-pagination] [aria-current="page"]', '1');

        $next = $crawler->filter('[data-test-pagination] a[rel="next"]');
        self::assertSame('?limit=5&sorting%5Bnationality%5D=asc&page=2', $next->attr('href'));

        $crawler = $this->client->click($next->link());

        self::assertSelectorTextSame('[data-test-pagination] [aria-current="page"]', '2');
        self::assertSelectorExists('[data-test-pagination] a[rel="prev"]');
    }

    #[Test]
    public function it_disables_the_previous_and_next_items_on_the_first_and_last_pages(): void
    {
        $disabledItems = '[data-test-pagination] li.sylius-grid__page--disabled > span[aria-disabled="true"]';

        $crawler = $this->client->request('GET', '/themed/books?limit=5');

        self::assertCount(1, $crawler->filter($disabledItems));
        self::assertCount(0, $crawler->filter('[data-test-pagination] li:first-child a'));
        // The disabled items get no "rel" attribute, which is for links only
        self::assertCount(0, $crawler->filter('[data-test-pagination] [rel]:not(a)'));
        self::assertSelectorNotExists('[data-test-pagination] a[rel="prev"]');

        $crawler = $this->client->request('GET', '/themed/books?limit=5&page=21');

        self::assertCount(1, $crawler->filter($disabledItems));
        self::assertCount(0, $crawler->filter('[data-test-pagination] li:last-child a'));
        self::assertSelectorNotExists('[data-test-pagination] a[rel="next"]');
    }

    #[Test]
    public function it_marks_the_filters_having_criteria_as_active(): void
    {
        $crawler = $this->client->request('GET', '/themed/books?criteria[title][type]=contains&criteria[title][value]=Park');

        self::assertSelectorExists('[data-test-filters-form].sylius-grid__filters--active');
        self::assertCount(1, $crawler->filter('.sylius-grid__filter--active'));
        self::assertCount(1, $crawler->filter('.sylius-grid__filter--title.sylius-grid__filter--active'));

        // The operator of the string filter alone does not make it active
        $this->client->request('GET', '/themed/books?criteria[title][type]=contains&criteria[title][value]=');

        self::assertSelectorNotExists('.sylius-grid__filters--active');
        self::assertSelectorNotExists('.sylius-grid__filter--active');
    }

    #[Test]
    public function it_changes_the_number_of_results_per_page(): void
    {
        $crawler = $this->client->request('GET', '/themed/books?page=2');

        self::assertSelectorTextSame('[data-test-limits] [aria-current]', '10');
        self::assertSame(['5', '15'], $crawler->filter('[data-test-limits] a')->each(
            static fn (Crawler $link): string => $link->text(),
        ));
        self::assertSame('?limit=15', $crawler->filter('[data-test-limits] a')->last()->attr('href'));
    }

    #[Test]
    public function it_renders_the_number_of_results(): void
    {
        $this->client->request('GET', '/themed/books?limit=5&page=2');
        self::assertSelectorTextSame('[data-test-results-count]', 'Showing 6 to 10 of 103 entries');

        $this->client->request('GET', '/themed/books?limit=5&page=21');
        self::assertSelectorTextSame('[data-test-results-count]', 'Showing 101 to 103 of 103 entries');
    }

    #[Test]
    public function it_renders_the_subitem_actions_the_field_classes_and_the_resource_ids(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-with-subitem-actions');

        self::assertResponseIsSuccessful();
        $firstRow = $crawler->filter('[data-test-grid-table-body] tr')->first();
        self::assertNotSame('', (string) $firstRow->attr('data-test-resource-id'));
        // The item actions are rendered next to a disclosure widget with the subitem actions
        self::assertSame(['Details'], $firstRow->filter('[data-test-actions] > div > a')->each(
            static fn (Crawler $action): string => trim($action->text()),
        ));
        self::assertSame(['Duplicate', 'Archive'], $firstRow->filter('[data-test-actions] [data-test-subitem-actions] a')->each(
            static fn (Crawler $action): string => trim($action->text()),
        ));
        self::assertCount(1, $firstRow->filter('[data-test-subitem-actions] > summary'));
        // The classes of the field options are added to the ones of the theme
        self::assertStringEndsWith(' header_class_of_the_field', (string) $crawler->filter('th[data-test-header="title"]')->attr('class'));
        self::assertStringEndsWith(' cell_class_of_the_field', (string) $firstRow->filter('td[data-test-title]')->attr('class'));
    }

    #[Test]
    public function it_renders_the_main_actions_and_the_bulk_actions_with_their_form_and_checkboxes(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-with-subitem-actions');

        self::assertSelectorTextSame('[data-test-main-actions] a[href="/books/import"]', 'Import');
        // The bulk actions and the checkboxes belong to an empty form, so that the bulk actions can hold forms of their own
        $bulkFormId = 'sylius-grid-app_book_with_subitem_actions-bulk';
        self::assertCount(1, $crawler->filter(sprintf('form#%s[method="post"][hidden]:empty', $bulkFormId)));
        self::assertCount(0, $crawler->filter('[data-test-bulk-actions] form'));
        $export = $crawler->filter('[data-test-bulk-actions] button[data-test-bulk-action="export"]');
        self::assertSame($bulkFormId, $export->attr('form'));
        self::assertSame('/books/export', $export->attr('formaction'));
        $checkboxes = $crawler->filter('[data-test-grid-table-body] input[type="checkbox"][name="ids[]"]');
        self::assertCount(10, $checkboxes);
        self::assertSame($bulkFormId, $checkboxes->first()->attr('form'));
        self::assertSame((string) $crawler->filter('[data-test-grid-table-body] tr')->first()->attr('data-test-resource-id'), $checkboxes->first()->attr('value'));
        // The selection column comes first, with a label for the screen readers only (the theme is "bootstrap_5")
        self::assertCount(1, $crawler->filter('thead th:first-child > span.visually-hidden'));
        self::assertSame(['Title ↑', 'Currency', 'Actions'], $crawler->filter('thead th:not(:first-child)')->each(
            static fn (Crawler $header): string => trim($header->text()),
        ));
    }

    #[Test]
    public function it_renders_the_toolbar_only_when_one_of_its_blocks_renders_something(): void
    {
        /** @var GridThemeEngine $engine */
        $engine = self::getContainer()->get('sylius_grid.theme_engine');
        $definition = Grid::fromCodeAndDriverConfiguration('books_without_pagination', 'doctrine/orm', []);
        $mainActions = ActionGroup::named('main');
        $import = Action::fromNameAndType('import', 'link');
        $import->setLabel('Import');
        $import->setOptions(['link' => ['url' => '/books/import']]);
        $mainActions->addAction($import);
        $definition->addActionGroup($mainActions);
        // Without a pager, the limits are not rendered
        $gridView = new GridView([], $definition, new Parameters());

        self::assertStringContainsString('/books/import', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView]));

        $engine->addThemes($gridView, ['themed/_theme_without_main_actions.html.twig']);

        self::assertSame('', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView]));
    }

    #[Test]
    public function it_renders_each_block_on_its_own(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-by-blocks?limit=5');

        self::assertResponseIsSuccessful();
        self::assertCount(5, $crawler->filter('[data-test-section="filters"] [data-test-filters-form] .sylius-grid__filter'));
        self::assertSame(['Title ↑', 'Nationality', 'Currency', 'Author', 'Actions'], $crawler->filter('[data-test-section="table"] thead th')->each(
            static fn (Crawler $header): string => trim($header->text()),
        ));
        self::assertCount(5, $crawler->filter('[data-test-section="table"] [data-test-actions]'));
        self::assertSelectorTextSame('[data-test-section="footer"] [data-test-results-count]', 'Showing 1 to 5 of 103 entries');
    }

    #[Test]
    public function it_renders_the_no_results_block_when_the_grid_is_empty(): void
    {
        $this->client->request('GET', '/themed/books?criteria[title][value]=not_matching_any_book');

        self::assertSelectorExists('[data-test-no-results]');
        self::assertSelectorNotExists('table.sylius-grid__table');
    }

    #[Test]
    public function it_renders_the_blocks_of_a_theme_added_by_the_page(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-with-page-theme');

        self::assertResponseIsSuccessful();
        self::assertCount(40, $crawler->filter('[data-test-grid-table-body] td.page-theme-cell')); // 10 rows of 4 fields
        // The other blocks still come from the default theme
        self::assertSelectorExists('[data-test-pagination]');
    }

    #[Test]
    public function it_renders_a_grid_with_the_bootstrap_5_theme_named_without_its_path(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-bootstrap-5?limit=5');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.table-responsive > table.table.table-hover');
        self::assertSelectorExists('[data-test-limits].btn-group > .btn.active[aria-current]');
        self::assertSelectorExists('[data-test-pagination] ul.pagination > li.page-item.active > span.page-link[aria-current="page"]');
        self::assertSame('page-link', $crawler->filter('[data-test-pagination] a[rel="next"]')->attr('class'));
        self::assertSame('btn btn-primary', $crawler->filter('[data-test-filter]')->attr('class'));
    }

    #[Test]
    public function it_renders_a_grid_with_the_tailwind_theme(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-tailwind?limit=5');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('table.min-w-full');
        self::assertStringContainsString('bg-gray-900', (string) $crawler->filter('[data-test-pagination] [aria-current="page"]')->attr('class'));
        // The other blocks come from the default theme
        self::assertCount(5, $this->getTitles($crawler));
    }

    #[Test]
    public function it_gives_each_grid_of_a_page_its_own_id_and_bulk_actions_form(): void
    {
        $crawler = $this->client->request('GET', '/themed/books-three-times');

        $grids = $crawler->filter('[data-test-grid="app_book_with_subitem_actions"]');
        self::assertSame(
            ['sylius-grid-app_book_with_subitem_actions', 'sylius-grid-app_book_with_subitem_actions-2', 'similar_books'],
            $grids->each(static fn (Crawler $grid): ?string => $grid->attr('id')),
        );

        foreach ($grids as $index => $grid) {
            $grid = new Crawler($grid);
            $bulkFormId = sprintf('%s-bulk', (string) $grid->attr('id'));

            self::assertCount(1, $grid->filter(sprintf('form#%s[method="post"][hidden]', $bulkFormId)), sprintf('grid %d', $index));
            self::assertSame($bulkFormId, $grid->filter('[data-test-bulk-action="export"]')->attr('form'));
            self::assertSame([$bulkFormId], array_values(array_unique($grid->filter('input[name="ids[]"]')->each(
                static fn (Crawler $checkbox): ?string => $checkbox->attr('form'),
            ))));
        }
    }

    #[Test]
    public function it_renders_a_live_grid_with_the_default_template_of_the_bundle(): void
    {
        $crawler = $this->createLiveComponent('themed_book_grid', [], $this->client)->render()->crawler();

        self::assertCount(10, $this->getTitles($crawler));

        $form = $crawler->filter('form[data-test-filters-form]');
        self::assertSame('norender|*', $form->attr('data-model'));
        self::assertNull($form->attr('method'));
        self::assertSame('resetFilters', $crawler->filter('[data-test-reset]')->attr('data-live-action-param'));

        $sortLink = $crawler->filter('[data-test-header="nationality"] a');
        self::assertSame('changeSorting', $sortLink->attr('data-live-action-param'));
        self::assertSame('{"nationality":"asc"}', $sortLink->attr('data-live-sorting-param'));

        $nextPage = $crawler->filter('[data-test-pagination] a[rel="next"]');
        self::assertSame('changePage', $nextPage->attr('data-live-action-param'));
        self::assertSame('2', $nextPage->attr('data-live-page-param'));
    }

    #[Test]
    public function it_keeps_the_live_theme_when_the_live_grid_is_rendered_again(): void
    {
        $component = $this->createLiveComponent('themed_book_grid', [], $this->client);

        $component->call('changePage', ['page' => 2]);

        $crawler = $component->render()->crawler();
        self::assertSame('2', $crawler->filter('[data-test-pagination] [aria-current="page"]')->text());
        self::assertSame('1', $crawler->filter('[data-test-pagination] a[rel="prev"]')->attr('data-live-page-param'));
        self::assertSame('norender|*', $crawler->filter('form[data-test-filters-form]')->attr('data-model'));
    }

    #[Test]
    public function it_gives_a_live_grid_an_id_based_on_the_component_id_which_does_not_change_when_it_is_rendered_again(): void
    {
        $component = $this->createLiveComponent('themed_book_grid', [], $this->client);
        $crawler = $component->render()->crawler();

        $componentId = (string) $crawler->filter('[data-live-name-value]')->attr('id');
        self::assertNotSame('', $componentId);
        $gridId = sprintf('sylius-grid-%s', $componentId);
        self::assertSame($gridId, $crawler->filter('[data-test-grid]')->attr('id'));

        $component->call('changePage', ['page' => 2]);

        self::assertSame($gridId, $component->render()->crawler()->filter('[data-test-grid]')->attr('id'));
    }

    #[Test]
    public function it_renders_a_live_grid_with_the_bootstrap_5_theme_under_the_live_theme(): void
    {
        $component = $this->createLiveComponent('bootstrap_book_grid', [], $this->client);

        $component->call('changePage', ['page' => 2]);

        $crawler = $component->render()->crawler();
        // The classes come from the Bootstrap 5 theme...
        self::assertCount(1, $crawler->filter('.table-responsive > table.table.table-hover'));
        $previousPage = $crawler->filter('[data-test-pagination] ul.pagination > li.page-item > a.page-link[rel="prev"]');
        self::assertCount(1, $previousPage);
        // ... and the behaviour from the live theme
        self::assertSame('changePage', $previousPage->attr('data-live-action-param'));
        self::assertSame('1', $previousPage->attr('data-live-page-param'));
        self::assertSame('btn btn-primary', $crawler->filter('[data-test-filter]')->attr('class'));
        self::assertSame('norender|*', $crawler->filter('form[data-test-filters-form]')->attr('data-model'));
        self::assertSame('changeLimit', $crawler->filter('[data-test-limits] a.btn')->first()->attr('data-live-action-param'));
    }

    /**
     * @return list<string>
     */
    private function getTitles(Crawler $crawler): array
    {
        return $crawler->filter('[data-test-grid-table-body] [data-test-title]')->each(
            static fn (Crawler $cell): string => $cell->text(),
        );
    }
}
