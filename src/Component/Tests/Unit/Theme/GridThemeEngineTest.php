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

namespace Sylius\Component\Grid\Tests\Unit\Theme;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Definition\Action;
use Sylius\Component\Grid\Definition\ActionGroup;
use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Theme\GridThemeEngine;
use Sylius\Component\Grid\Twig\GridThemeExtension;
use Sylius\Component\Grid\View\GridView;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(GridThemeEngine::class)]
#[CoversClass(GridThemeExtension::class)]
final class GridThemeEngineTest extends TestCase
{
    private const DEFAULT_THEME = <<<'TWIG'
        {% block grid %}[default grid: {{ sylius_grid_render_block(grid, 'title') }}]{% endblock %}
        {% block title %}default title{% endblock %}
        {% block footer %}default footer{% endblock %}
        TWIG;

    private Environment $twig;

    #[Test]
    public function it_renders_a_block_from_the_last_theme_defining_it(): void
    {
        $engine = $this->createEngine(['first.html.twig', 'second.html.twig'], [
            'first.html.twig' => '{% block title %}first title{% endblock %}{% block footer %}first footer{% endblock %}',
            'second.html.twig' => '{% block title %}second title{% endblock %}',
        ]);
        $gridView = $this->createGridView();

        self::assertSame('[default grid: second title]', $engine->renderBlock($gridView, 'grid', ['grid' => $gridView]));
        self::assertSame('first footer', $engine->renderBlock($gridView, 'footer', ['grid' => $gridView]));
    }

    #[Test]
    public function it_renders_the_parent_block_of_a_theme_extending_another_one(): void
    {
        $engine = $this->createEngine(['child.html.twig'], [
            'child.html.twig' => "{% extends '@SyliusGrid/themes/default.html.twig' %}{% block title %}<{{ parent() }}>{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame('<default title>', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));
    }

    #[Test]
    public function it_adds_the_themes_of_a_grid_view_after_the_configured_ones(): void
    {
        $engine = $this->createEngine(['configured.html.twig'], [
            'configured.html.twig' => '{% block title %}configured title{% endblock %}{% block footer %}configured footer{% endblock %}',
            'page.html.twig' => '{% block title %}page title{% endblock %}',
        ]);
        $gridView = $this->createGridView();
        $otherGridView = $this->createGridView();

        $engine->addThemes($gridView, ['page.html.twig']);

        self::assertSame(
            [GridThemeEngine::DEFAULT_THEME, 'configured.html.twig', 'page.html.twig'],
            $engine->getThemes($gridView),
        );
        self::assertSame('page title', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));
        self::assertSame('configured footer', $engine->renderBlock($gridView, 'footer', ['grid' => $gridView]));
        self::assertSame('configured title', $engine->renderBlock($otherGridView, 'title', ['grid' => $otherGridView]));
    }

    #[Test]
    public function it_drops_the_configured_themes_of_a_grid_view_with_only_its_themes_but_keeps_the_default_one(): void
    {
        $engine = $this->createEngine(['configured.html.twig'], [
            'configured.html.twig' => '{% block title %}configured title{% endblock %}',
            'page.html.twig' => '{% block footer %}page footer{% endblock %}',
        ]);
        $gridView = $this->createGridView();

        $engine->addThemes($gridView, ['page.html.twig'], only: true);

        self::assertSame([GridThemeEngine::DEFAULT_THEME, 'page.html.twig'], $engine->getThemes($gridView));
        self::assertSame('default title', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));
    }

    #[Test]
    public function it_resolves_the_themes_of_the_bundle_named_without_their_path(): void
    {
        $engine = $this->createEngine(['bootstrap_5']);
        $gridView = $this->createGridView();

        $engine->addThemes($gridView, ['tailwind', 'app/grid.html.twig', 'page.html.twig']);

        self::assertSame([
            GridThemeEngine::DEFAULT_THEME,
            '@SyliusGrid/themes/bootstrap_5.html.twig',
            '@SyliusGrid/themes/tailwind.html.twig',
            'app/grid.html.twig',
            'page.html.twig',
        ], $engine->getThemes($gridView));
    }

    #[Test]
    public function it_renders_a_block_from_a_theme_added_after_the_block_was_rendered(): void
    {
        $engine = $this->createEngine([], [
            'page.html.twig' => '{% block title %}page title{% endblock %}',
        ]);
        $gridView = $this->createGridView();

        self::assertSame('default title', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));

        $engine->addThemes($gridView, ['page.html.twig']);

        self::assertSame('page title', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));
    }

    #[Test]
    public function it_adds_themes_from_the_sylius_grid_theme_tag(): void
    {
        $twig = $this->createTwig([], [
            'page.html.twig' => "{% sylius_grid_theme grid 'first.html.twig' %}{% sylius_grid_theme grid with ['second.html.twig'] %}{{ sylius_grid_render_block(grid, 'title') }}",
            'first.html.twig' => '{% block title %}first title{% endblock %}',
            'second.html.twig' => '{% block footer %}second footer{% endblock %}',
        ]);

        self::assertSame('first title', $twig->render('page.html.twig', ['grid' => $this->createGridView()]));
    }

    #[Test]
    public function it_gives_the_variables_of_the_template_rendering_a_block_to_the_block(): void
    {
        $this->createEngine(['hookable.html.twig'], [
            'hookable.html.twig' => '{% block title %}{{ hookable_metadata }} {{ row }}{% endblock %}',
            'page.html.twig' => "{{ sylius_grid_render_block(grid, 'title', {row: 'first row'}) }}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame(
            'metadata of the hook first row',
            $this->twig->render('page.html.twig', ['grid' => $gridView, 'hookable_metadata' => 'metadata of the hook']),
        );
    }

    #[Test]
    public function it_gives_the_shared_variables_to_a_block_rendered_on_its_own(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => <<<'TWIG'
                {% block fields %}{{ fields|map(field => field.name)|join(',') }}|{{ item_actions|map(action => action.name)|join(',') }}|{{ bulk_actions|length }}|{{ subitem_actions|length }}|{{ filters|length }}|{{ bulk_form_id }}{% endblock %}
                TWIG,
        ]);
        $definition = Grid::fromCodeAndDriverConfiguration('books', 'doctrine/orm', []);
        foreach (['title' => 2, 'author' => 1] as $name => $position) {
            $field = Field::fromNameAndType($name, 'string');
            $field->setPosition($position);
            $definition->addField($field);
        }
        $itemActions = ActionGroup::named('item');
        foreach (['update' => 2, 'show' => 1] as $name => $position) {
            $action = Action::fromNameAndType($name, $name);
            $action->setPosition($position);
            $itemActions->addAction($action);
        }
        $definition->addActionGroup($itemActions);
        $gridView = new GridView([], $definition, new Parameters());

        self::assertSame('author,title|show,update|0|0|0|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'fields', ['grid' => $gridView]));
        // The fields given by the page (e.g. without the hidden fields of a live grid) are kept, and sorted
        self::assertSame('title|show,update|0|0|0|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'fields', [
            'grid' => $gridView,
            'fields' => [$definition->getField('title')],
        ]));
    }

    #[Test]
    public function it_gives_the_main_actions_to_the_blocks(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block main %}{{ main_actions|map(action => action.name)|join(",") }}{% endblock %}',
        ]);
        $definition = Grid::fromCodeAndDriverConfiguration('books', 'doctrine/orm', []);
        $mainActions = ActionGroup::named('main');
        foreach (['import' => 2, 'create' => 1] as $name => $position) {
            $action = Action::fromNameAndType($name, $name);
            $action->setPosition($position);
            $mainActions->addAction($action);
        }
        $definition->addActionGroup($mainActions);
        $gridView = new GridView([], $definition, new Parameters());

        self::assertSame('create,import', $engine->renderBlock($gridView, 'main', ['grid' => $gridView]));
    }

    #[Test]
    public function it_gives_the_filters_having_criteria_to_the_blocks(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block active %}{{ active_filters|join(",") }}{% endblock %}',
        ]);
        $definition = Grid::fromCodeAndDriverConfiguration('books', 'doctrine/orm', []);
        foreach (['title', 'price', 'published_at', 'state', 'available'] as $name) {
            $definition->addFilter(Filter::fromNameAndType($name, 'string'));
        }
        $gridView = new GridView([], $definition, new Parameters(['criteria' => [
            'title' => ['type' => 'contains', 'value' => 'Park'],
            // The operator of the string filter and the currency of the money filter are always submitted
            'price' => ['greaterThan' => '', 'lessThan' => '', 'currency' => 'EUR'],
            'published_at' => ['from' => ['date' => '', 'time' => ''], 'to' => ['date' => '2026-12-15', 'time' => '']],
            'state' => [],
            'available' => '',
        ]]));

        self::assertSame('title,published_at', $engine->renderBlock($gridView, 'active', ['grid' => $gridView]));
    }

    #[Test]
    public function it_turns_the_code_of_a_grid_into_a_valid_id(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block ids %}{{ grid_id }}|{{ bulk_form_id }}|{{ sylius_grid_id(grid) }}|{{ sylius_grid_bulk_form_id(grid) }}{% endblock %}',
        ]);
        $gridView = $this->createGridView('App\\Grid\\BookGrid');
        $hash = hash('crc32b', 'App\\Grid\\BookGrid');

        self::assertSame(
            sprintf('sylius-grid-app-grid-bookgrid-%1$s|sylius-grid-app-grid-bookgrid-%1$s-bulk|sylius-grid-app-grid-bookgrid-%1$s|sylius-grid-app-grid-bookgrid-%1$s-bulk', $hash),
            $engine->renderBlock($gridView, 'ids', ['grid' => $gridView]),
        );
    }

    #[Test]
    public function it_gives_its_own_id_to_each_grid_view_of_the_same_code(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}',
        ]);
        $gridView = $this->createGridView();
        $sameCodeGridView = $this->createGridView();
        $thirdGridView = $this->createGridView();

        self::assertSame('sylius-grid-books|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView]));
        self::assertSame('sylius-grid-books-2|sylius-grid-books-2-bulk', $engine->renderBlock($sameCodeGridView, 'ids', ['grid' => $sameCodeGridView]));
        self::assertSame('sylius-grid-books-3', $engine->getGridId($thirdGridView));
        // The id of a grid view does not change between its blocks
        self::assertSame('sylius-grid-books|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView]));
    }

    #[Test]
    public function it_keeps_apart_the_codes_having_the_same_normalized_code(): void
    {
        $engine = $this->createEngine();

        self::assertNotSame(
            $engine->getGridId($this->createGridView('Acme\\Grid\\BookGrid')),
            $engine->getGridId($this->createGridView('Acme-Grid-BookGrid')),
        );
        self::assertSame('sylius-grid-acme-grid-bookgrid', $engine->getGridId($this->createGridView('acme-grid-bookgrid')));
    }

    #[Test]
    public function it_keeps_the_ids_given_by_the_page_for_the_grid_view(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}',
        ]);
        $gridView = $this->createGridView();
        $otherGridView = $this->createGridView();

        self::assertSame('similar_books|similar_books-bulk', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView, 'grid_id' => 'similar_books']));
        self::assertSame('similar_books', $engine->getGridId($gridView));
        self::assertSame('similar_books-bulk', $engine->getBulkFormId($gridView));

        self::assertSame('similar_books|selection', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView, 'bulk_form_id' => 'selection']));
        self::assertSame('selection', $engine->getBulkFormId($gridView));

        // The other grid views of the code do not take a given id
        self::assertSame('sylius-grid-books', $engine->getGridId($otherGridView));
    }

    #[Test]
    public function it_forgets_the_ids_of_the_grids_on_reset(): void
    {
        $engine = $this->createEngine();
        $engine->getGridId($this->createGridView());

        $engine->reset();

        self::assertSame('sylius-grid-books', $engine->getGridId($this->createGridView()));
    }

    #[Test]
    public function it_throws_an_exception_when_no_theme_defines_a_block(): void
    {
        $engine = $this->createEngine();
        $gridView = $this->createGridView();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('None of the themes of the "books" grid defines the "not_defined" block');

        $engine->renderBlock($gridView, 'not_defined', ['grid' => $gridView]);
    }

    #[Test]
    public function it_finds_the_template_of_a_type_in_the_last_theme_having_it_or_a_default_template_of_its_kind(): void
    {
        $engine = $this->createEngine(['first.html.twig', 'second.html.twig'], [
            '@SyliusGrid/themes/default/filter/default.html.twig' => '',
            '@SyliusGrid/themes/default/filter/string.html.twig' => '',
            'first/filter/date.html.twig' => '',
            'second/filter/default.html.twig' => '',
            'second/action/delete.html.twig' => '',
        ]);
        $gridView = $this->createGridView();

        // The default filter template of a later theme wins over the template of the type in an earlier theme
        self::assertSame('second/filter/default.html.twig', $engine->findTypeTemplate($gridView, 'filter', 'string'));
        self::assertSame('second/filter/default.html.twig', $engine->findTypeTemplate($gridView, 'filter', 'date'));
        self::assertSame('second/action/delete.html.twig', $engine->findTypeTemplate($gridView, 'action', 'delete'));
        self::assertNull($engine->findTypeTemplate($gridView, 'action', 'update'));
    }

    #[Test]
    public function it_prefers_the_template_of_an_action_type_in_any_theme_over_a_default_template(): void
    {
        $engine = $this->createEngine(['first.html.twig', 'second.html.twig'], [
            '@SyliusGrid/themes/default/action/default.html.twig' => '',
            '@SyliusGrid/themes/default/action/delete.html.twig' => '',
            '@SyliusGrid/themes/default/bulk_action/delete.html.twig' => '',
            'second/action/default.html.twig' => '',
            'second/bulk_action/default.html.twig' => '',
        ]);
        $gridView = $this->createGridView();

        self::assertSame('@SyliusGrid/themes/default/action/delete.html.twig', $engine->findTypeTemplate($gridView, 'action', 'delete'));
        self::assertSame('@SyliusGrid/themes/default/bulk_action/delete.html.twig', $engine->findTypeTemplate($gridView, 'bulk_action', 'delete'));
        self::assertSame('second/action/default.html.twig', $engine->findTypeTemplate($gridView, 'action', 'link'));
    }

    #[Test]
    public function it_moves_a_theme_added_again_after_the_other_ones(): void
    {
        $engine = $this->createEngine(['bootstrap_5', 'tailwind']);
        $gridView = $this->createGridView();

        $engine->addThemes($gridView, ['bootstrap_5']);

        self::assertSame([
            GridThemeEngine::DEFAULT_THEME,
            '@SyliusGrid/themes/tailwind.html.twig',
            '@SyliusGrid/themes/bootstrap_5.html.twig',
        ], $engine->getThemes($gridView));

        $engine->addThemes($gridView, ['page.html.twig']);
        $engine->addThemes($gridView, ['bootstrap_5']);

        self::assertSame([
            GridThemeEngine::DEFAULT_THEME,
            '@SyliusGrid/themes/tailwind.html.twig',
            'page.html.twig',
            '@SyliusGrid/themes/bootstrap_5.html.twig',
        ], $engine->getThemes($gridView));
    }

    #[Test]
    public function it_gives_new_ids_to_a_grid_view_rendered_again(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => "{% block grid %}{{ sylius_grid_render_block(grid, 'ids') }}{% endblock %}{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        // A block rendered before the grid, e.g. in the header of the page, belongs to it
        self::assertSame('sylius-grid-books|selection', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView, 'bulk_form_id' => 'selection']));
        self::assertSame('sylius-grid-books|selection', $engine->renderBlock($gridView, 'grid', ['grid' => $gridView]));
        self::assertSame('sylius-grid-books-2|sylius-grid-books-2-bulk', $engine->renderBlock($gridView, 'grid', ['grid' => $gridView]));
        self::assertSame('similar_books|similar_books-bulk', $engine->renderBlock($gridView, 'grid', ['grid' => $gridView, 'grid_id' => 'similar_books']));
    }

    #[Test]
    public function it_keeps_the_given_bulk_form_id_when_a_grid_id_is_given_to_a_later_block(): void
    {
        $engine = $this->createEngine();
        $gridView = $this->createGridView();

        $engine->addSharedVariables($gridView, ['bulk_form_id' => 'selection']);
        $variables = $engine->addSharedVariables($gridView, ['grid_id' => 'similar_books']);

        self::assertSame('similar_books', $variables['grid_id']);
        self::assertSame('selection', $variables['bulk_form_id']);
    }

    #[Test]
    public function it_keeps_a_given_bulk_form_id_which_is_the_same_as_the_automatic_one(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => "{% block toolbar %}{{ sylius_grid_render_block(grid, 'ids') }}{% endblock %}{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame('sylius-grid-books|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView, 'bulk_form_id' => 'sylius-grid-books-bulk']));
        self::assertSame('books_panel|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView, 'grid_id' => 'books_panel']));
    }

    #[Test]
    public function it_does_not_take_the_bulk_form_id_inherited_by_a_nested_block_for_a_given_one(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => "{% block toolbar %}{{ sylius_grid_render_block(grid, 'ids') }}{% endblock %}{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame('sylius-grid-books|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView]));
        self::assertSame('books_panel|books_panel-bulk', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView, 'grid_id' => 'books_panel']));
    }

    #[Test]
    public function it_keeps_a_bulk_form_id_given_by_a_nested_block_which_is_the_same_as_the_automatic_one(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => "{% block header %}{{ sylius_grid_render_block(grid, 'ids', {bulk_form_id: 'sylius-grid-books-bulk'}) }}{% endblock %}{% block grid %}{{ sylius_grid_render_block(grid, 'ids') }}{% endblock %}{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame('sylius-grid-books|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'header', ['grid' => $gridView]));
        self::assertSame('books_panel|sylius-grid-books-bulk', $engine->renderBlock($gridView, 'grid', ['grid' => $gridView, 'grid_id' => 'books_panel']));
    }

    #[Test]
    public function it_derives_the_bulk_form_id_from_a_grid_id_given_by_a_nested_block(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => "{% block toolbar %}{{ sylius_grid_render_block(grid, 'ids', {grid_id: 'books_panel'}) }},{{ sylius_grid_render_block(grid, 'ids') }}{% endblock %}{% block ids %}{{ grid_id }}|{{ bulk_form_id }}{% endblock %}",
        ]);
        $gridView = $this->createGridView();

        self::assertSame('books_panel|books_panel-bulk,books_panel|books_panel-bulk', $engine->renderBlock($gridView, 'toolbar', ['grid' => $gridView]));
        self::assertSame('other_panel|other_panel-bulk', $engine->renderBlock($gridView, 'ids', ['grid' => $gridView, 'grid_id' => 'other_panel']));
    }

    #[Test]
    public function it_does_not_read_the_data_for_a_block_which_does_not_use_the_rows(): void
    {
        $engine = $this->createEngine();
        $data = (static function (): iterable {
            throw new \RuntimeException('The data must not be read.');
            yield; // @phpstan-ignore deadCode.unreachable
        })();
        $gridView = new GridView($data, Grid::fromCodeAndDriverConfiguration('books', 'doctrine/orm', []), new Parameters());

        self::assertSame('default title', $engine->renderBlock($gridView, 'title', ['grid' => $gridView]));
    }

    #[Test]
    public function it_always_keeps_the_default_theme_first(): void
    {
        $engine = $this->createEngine(['bootstrap_5']);
        $gridView = $this->createGridView();

        $engine->addThemes($gridView, ['default']);

        self::assertSame([GridThemeEngine::DEFAULT_THEME, '@SyliusGrid/themes/bootstrap_5.html.twig'], $engine->getThemes($gridView));
    }

    #[Test]
    public function it_gives_the_rows_of_a_generator_to_several_blocks(): void
    {
        $engine = $this->createEngine(['theme.html.twig'], [
            'theme.html.twig' => '{% block table %}{{ rows|length }}:{% for row in rows %}{{ row }}{% endfor %}{% endblock %}',
        ]);
        $data = (static function (): iterable {
            yield 'a';
            yield 'b';
        })();
        $gridView = new GridView($data, Grid::fromCodeAndDriverConfiguration('books', 'doctrine/orm', []), new Parameters());

        self::assertSame('2:ab', $engine->renderBlock($gridView, 'table', ['grid' => $gridView]));
        self::assertSame('2:ab', $engine->renderBlock($gridView, 'table', ['grid' => $gridView]));
    }

    #[Test]
    public function it_requires_a_csrf_token_manager_to_render_a_csrf_token(): void
    {
        $extension = new GridThemeExtension($this->createEngine());

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The template of the "remove" action of type "delete" needs a CSRF token manager.');

        $extension->getCsrfToken(Action::fromNameAndType('remove', 'delete'), 42);
    }

    /**
     * @param list<string> $themes
     * @param array<string, string> $templates
     */
    private function createEngine(array $themes = [], array $templates = []): GridThemeEngine
    {
        $this->twig = new Environment(new ArrayLoader([GridThemeEngine::DEFAULT_THEME => self::DEFAULT_THEME, ...$templates]));
        $engine = new GridThemeEngine($this->twig, $themes);
        $this->twig->addExtension(new GridThemeExtension($engine));

        return $engine;
    }

    /**
     * @param list<string> $themes
     * @param array<string, string> $templates
     */
    private function createTwig(array $themes, array $templates): Environment
    {
        $this->createEngine($themes, $templates);

        return $this->twig;
    }

    private function createGridView(string $code = 'books'): GridView
    {
        return new GridView([], Grid::fromCodeAndDriverConfiguration($code, 'doctrine/orm', []), new Parameters());
    }
}
