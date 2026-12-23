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

namespace Sylius\Grid\Theme;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Filter;
use Sylius\Grid\View\GridViewInterface;
use Twig\Environment;
use Twig\TemplateWrapper;

/**
 * Renders the parts of a grid from a list of themes, as the form themes do for the forms.
 *
 * A theme is a Twig template made of blocks (e.g. "table", "pagination"). A block is rendered from the last theme
 * that defines it, and the default theme always comes first, so that every block can be rendered.
 * The templates of the filter, action and bulk action types live next to the theme, in a directory named after it
 * (e.g. "@SyliusGrid/themes/default/filter/string.html.twig" for "@SyliusGrid/themes/default.html.twig").
 * A theme of the bundle can be named without its path (e.g. "bootstrap_5" for "@SyliusGrid/themes/bootstrap_5.html.twig").
 *
 * @experimental
 */
final class GridThemeEngine
{
    public const DEFAULT_THEME = '@SyliusGrid/themes/default.html.twig';

    private const GRID_BLOCK = 'grid';

    /** @var \WeakMap<GridViewInterface, array{themes: list<string>, only: bool}> */
    private \WeakMap $viewThemes;

    /** @var \WeakMap<GridViewInterface, array<string, TemplateWrapper|null>> The theme rendering each block of a grid view */
    private \WeakMap $resolvedBlocks;

    /** @var \WeakMap<GridViewInterface, array<string, mixed>> The variables shared by the blocks of a grid view */
    private \WeakMap $sharedVariables;

    /** @var \WeakMap<GridViewInterface, array{grid_id: string, bulk_form_id: string}> The ids of a grid view in the page */
    private \WeakMap $ids;

    /** @var \WeakMap<GridViewInterface, true> The grid views whose "grid" block has been rendered in the current request */
    private \WeakMap $renderedGridViews;

    /** @var \WeakMap<GridViewInterface, true> The grid views whose bulk form id was given by the page */
    private \WeakMap $givenBulkFormIds;

    /** The number of blocks being rendered, one inside another */
    private int $renderingDepth = 0;

    /** @var array<string, true> The ids of the grids rendered in the current request */
    private array $usedIds = [];

    /** @var list<string> */
    private readonly array $themes;

    /** @var array<string, TemplateWrapper> */
    private array $loadedThemes = [];

    /** @var array<string, bool> */
    private array $existingTemplates = [];

    /**
     * @param list<string> $themes The themes of every grid, after the default one
     */
    public function __construct(
        private readonly Environment $twig,
        array $themes = [],
    ) {
        $this->themes = array_map(self::normalizeTheme(...), $themes);
        $this->viewThemes = new \WeakMap();
        $this->resolvedBlocks = new \WeakMap();
        $this->sharedVariables = new \WeakMap();
        $this->ids = new \WeakMap();
        $this->renderedGridViews = new \WeakMap();
        $this->givenBulkFormIds = new \WeakMap();
    }

    /**
     * Adds themes to a grid view, after the configured ones, or after the default one only.
     * A theme the grid view already has is moved after the other ones.
     *
     * @param list<string> $themes
     */
    public function addThemes(GridViewInterface $gridView, array $themes, bool $only = false): void
    {
        $current = $this->viewThemes[$gridView] ?? ['themes' => [], 'only' => false];

        $this->viewThemes[$gridView] = [
            'themes' => self::keepLastOccurrences([...$current['themes'], ...array_map(self::normalizeTheme(...), $themes)]),
            'only' => $current['only'] || $only,
        ];

        unset($this->resolvedBlocks[$gridView]);
    }

    /**
     * @return list<string> The themes of the grid view, from the default one, always the first, to the last one
     */
    public function getThemes(GridViewInterface $gridView): array
    {
        $viewThemes = $this->viewThemes[$gridView] ?? ['themes' => [], 'only' => false];

        $themes = [];
        if (!$viewThemes['only']) {
            array_push($themes, ...$this->themes);
        }
        array_push($themes, ...$viewThemes['themes']);

        return [self::DEFAULT_THEME, ...array_values(array_diff(self::keepLastOccurrences($themes), [self::DEFAULT_THEME]))];
    }

    /**
     * @param array<string, mixed> $context The variables of the template rendering the block
     * @param array<string, mixed> $variables The variables given to the block, which win over the ones of the context
     */
    public function renderBlock(GridViewInterface $gridView, string $blockName, array $context, array $variables = []): string
    {
        // The ids in the context of a block rendering another one come from the engine: only the given ones are explicit
        if ($this->renderingDepth > 0) {
            unset($context['grid_id'], $context['bulk_form_id']);
        }

        $context = [...$context, ...$variables];

        $template = $this->findBlockTheme($gridView, $blockName);

        if (null === $template) {
            throw new \InvalidArgumentException(sprintf(
                'None of the themes of the "%s" grid defines the "%s" block (themes: "%s").',
                $gridView->getDefinition()->getCode(),
                $blockName,
                implode('", "', $this->getThemes($gridView)),
            ));
        }

        if (self::GRID_BLOCK === $blockName) {
            // The same grid view rendered again is another grid of the page, which needs ids of its own
            if (isset($this->renderedGridViews[$gridView])) {
                unset($this->ids[$gridView], $this->givenBulkFormIds[$gridView]);
            }

            $this->renderedGridViews[$gridView] = true;
        }

        $context = $this->addSharedVariables($gridView, $context);

        ++$this->renderingDepth;

        try {
            return $template->renderBlock($blockName, $context);
        } finally {
            --$this->renderingDepth;
        }
    }

    /**
     * Adds the variables shared by the blocks to their context, unless given, so that any block can be rendered on its
     * own (e.g. by a Twig hook): the rows, the fields and filters to render, the main, bulk, item and subitem actions, all sorted
     * by position, the names of the filters having criteria, the id of the grid and the id of the form of the bulk actions.
     * A "grid_id" or "bulk_form_id" given by the page is kept for the grid view (see getGridId()).
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public function addSharedVariables(GridViewInterface $gridView, array $context): array
    {
        $sharedVariables = [
            ...($this->sharedVariables[$gridView] ??= $this->computeSharedVariables($gridView)),
            ...$this->resolveIds($gridView, $context),
        ];

        foreach (['fields', 'filters'] as $name) {
            // Given by the page, as the fields of a live grid without its hidden ones
            if (is_iterable($context[$name] ?? null)) {
                /** @var iterable<Field|Filter> $items */
                $items = $context[$name];
                $context[$name] = self::sortByPosition(is_array($items) ? $items : iterator_to_array($items));
            }
        }

        foreach ($sharedVariables as $name => $value) {
            $context[$name] ??= $value;
        }

        return $context;
    }

    /**
     * Finds the template of a type (e.g. the "string" filter) in the themes, from the last to the first one.
     *
     * For the filters, each theme is looked up for the template of the type, then for the default template of its kind
     * ("filter/default.html.twig"), so that a theme styles every type it does not know.
     *
     * For the actions, the template of the type is looked up in every theme before any default template: the default
     * template of a theme must not replace e.g. the form of the "delete" action, with its method and its CSRF token.
     *
     * @param string $kind "filter", "action" or "bulk_action"
     */
    public function findTypeTemplate(GridViewInterface $gridView, string $kind, string $type): ?string
    {
        $themes = array_reverse($this->getThemes($gridView));
        $candidates = [];

        if ('filter' === $kind) {
            foreach ($themes as $theme) {
                $candidates[] = $this->getTypeTemplateName($theme, $kind, $type);
                $candidates[] = $this->getTypeTemplateName($theme, $kind, 'default');
            }
        } else {
            foreach ([$type, 'default'] as $name) {
                foreach ($themes as $theme) {
                    $candidates[] = $this->getTypeTemplateName($theme, $kind, $name);
                }
            }
        }

        foreach ($candidates as $template) {
            if ($this->templateExists($template)) {
                return $template;
            }
        }

        return null;
    }

    /**
     * The id of the grid view in the page, valid as an HTML id and as a CSS selector, even when its code is a class name
     * (e.g. "sylius-grid-app-grid-bookgrid-<hash of the code>" for "App\\Grid\\BookGrid").
     * Each grid view rendered in a request gets its own id: the first grid view of a code gets "sylius-grid-<code>",
     * the next ones "sylius-grid-<code>-2", "-3"… A page can give its own "grid_id" to the blocks (e.g. a live grid, whose
     * id must not change between the requests re-rendering it), which is then kept for the grid view.
     * Rendering the "grid" block of the same grid view again gives it new ids, unless the page gives its own.
     */
    public function getGridId(GridViewInterface $gridView): string
    {
        return $this->resolveIds($gridView)['grid_id'];
    }

    /**
     * The id of the form of the bulk actions of the grid view, which the selection checkboxes and the bulk actions submit.
     */
    public function getBulkFormId(GridViewInterface $gridView): string
    {
        return $this->resolveIds($gridView)['bulk_form_id'];
    }

    /**
     * The prefix of the ids of the filter fields, so that several grids of a page do not share them. There is none outside
     * of the blocks of the themes: the templates of the applications may rely on the ids of the form.
     *
     * @internal
     */
    public function getFilterIdPrefix(GridViewInterface $gridView): ?string
    {
        return $this->renderingDepth > 0 ? $this->getGridId($gridView) . '-' : null;
    }

    /**
     * Forgets the ids of the grids rendered in the request, so that the next request starts again from the first ones.
     */
    public function reset(): void
    {
        $this->usedIds = [];
        $this->ids = new \WeakMap();
        $this->renderedGridViews = new \WeakMap();
        $this->givenBulkFormIds = new \WeakMap();
    }

    private function findBlockTheme(GridViewInterface $gridView, string $blockName): ?TemplateWrapper
    {
        $resolvedBlocks = $this->resolvedBlocks[$gridView] ?? [];

        if (!array_key_exists($blockName, $resolvedBlocks)) {
            $resolvedBlocks[$blockName] = null;

            foreach (array_reverse($this->getThemes($gridView)) as $theme) {
                $template = $this->loadTheme($theme);

                if ($template->hasBlock($blockName)) {
                    $resolvedBlocks[$blockName] = $template;

                    break;
                }
            }

            $this->resolvedBlocks[$gridView] = $resolvedBlocks;
        }

        return $resolvedBlocks[$blockName];
    }

    /**
     * @param list<string> $themes
     *
     * @return list<string>
     */
    private static function keepLastOccurrences(array $themes): array
    {
        return array_reverse(array_values(array_unique(array_reverse($themes))));
    }

    private static function normalizeTheme(string $theme): string
    {
        if (str_contains($theme, '/') || str_ends_with($theme, '.twig')) {
            return $theme;
        }

        return sprintf('@SyliusGrid/themes/%s.html.twig', $theme);
    }

    private function loadTheme(string $theme): TemplateWrapper
    {
        return $this->loadedThemes[$theme] ??= $this->twig->load($theme);
    }

    private function getTypeTemplateName(string $theme, string $kind, string $name): string
    {
        $directory = preg_replace('/\.html\.twig$|\.twig$/', '', $theme);

        return sprintf('%s/%s/%s.html.twig', $directory, $kind, $name);
    }

    private function templateExists(string $template): bool
    {
        return $this->existingTemplates[$template] ??= $this->twig->getLoader()->exists($template);
    }

    /**
     * @return array<string, mixed>
     */
    private function computeSharedVariables(GridViewInterface $gridView): array
    {
        $definition = $gridView->getDefinition();
        $actions = static fn (string $group): array => $definition->hasActionGroup($group) ? self::sortByPosition($definition->getEnabledActions($group)) : [];

        $criteria = $gridView->getParameters()->get('criteria', []);
        $criteria = is_array($criteria) ? $criteria : [];

        return [
            'active_filters' => array_values(array_filter(
                array_keys($definition->getEnabledFilters()),
                static fn (string $name): bool => self::hasValue($criteria[$name] ?? null),
            )),
            'bulk_actions' => $actions('bulk'),
            'fields' => self::sortByPosition($definition->getEnabledFields()),
            'filters' => self::sortByPosition($definition->getEnabledFilters()),
            'item_actions' => $actions('item'),
            'main_actions' => $actions('main'),
            'rows' => self::getRows($gridView->getData()),
            'subitem_actions' => $actions('subitem'),
        ];
    }

    /**
     * @param array<string, mixed> $context
     *
     * @return array{grid_id: string, bulk_form_id: string}
     */
    private function resolveIds(GridViewInterface $gridView, array $context = []): array
    {
        $ids = $this->ids[$gridView] ?? null;
        $givenGridId = self::nonEmptyString($context['grid_id'] ?? null);
        $givenBulkFormId = self::nonEmptyString($context['bulk_form_id'] ?? null);

        if (null !== $givenGridId && $givenGridId !== ($ids['grid_id'] ?? null)) {
            // A bulk form id given to a block rendered before is kept, as its controls already belong to this form
            $ids = [
                'grid_id' => $givenGridId,
                'bulk_form_id' => null !== $ids && isset($this->givenBulkFormIds[$gridView]) ? $ids['bulk_form_id'] : $givenGridId . '-bulk',
            ];
            $this->usedIds[$givenGridId] = true;
        }

        if (null === $ids) {
            $gridId = $this->generateGridId($gridView);
            $ids = ['grid_id' => $gridId, 'bulk_form_id' => $gridId . '-bulk'];
        }

        if (null !== $givenBulkFormId) {
            $this->givenBulkFormIds[$gridView] = true;
            $ids['bulk_form_id'] = $givenBulkFormId;
        }

        return $this->ids[$gridView] = $ids;
    }

    private function generateGridId(GridViewInterface $gridView): string
    {
        $code = $gridView->getDefinition()->getCode();
        $normalizedCode = trim((string) preg_replace('/[^a-z0-9_-]+/', '-', strtolower($code)), '-');

        // Keeps distinct codes having the same normalized code (e.g. "App\\Grid\\BookGrid" and "app-grid-bookgrid") apart
        if ($normalizedCode !== $code) {
            $normalizedCode = ltrim(sprintf('%s-%s', $normalizedCode, hash('crc32b', $code)), '-');
        }

        $baseId = sprintf('sylius-grid-%s', $normalizedCode);
        $gridId = $baseId;
        for ($index = 2; isset($this->usedIds[$gridId]); ++$index) {
            $gridId = sprintf('%s-%d', $baseId, $index);
        }

        $this->usedIds[$gridId] = true;

        return $gridId;
    }

    /**
     * The data of the grid, wrapped when they cannot be counted: Twig would iterate them to count them, and a generator
     * can be iterated only once.
     */
    private static function getRows(mixed $data): mixed
    {
        return $data instanceof \Traversable && !$data instanceof \Countable ? new LazyRows($data) : $data;
    }

    private static function nonEmptyString(mixed $value): ?string
    {
        return is_string($value) && '' !== $value ? $value : null;
    }

    /**
     * Whether the criteria of a filter have a value. The operator of the string filter ("type") and the currency of the
     * money filter are always submitted with the filters form: they alone do not make the filter active.
     */
    private static function hasValue(mixed $criteria): bool
    {
        if (is_array($criteria)) {
            foreach ($criteria as $key => $value) {
                if (!in_array($key, ['type', 'currency'], true) && self::hasValue($value)) {
                    return true;
                }
            }

            return false;
        }

        return null !== $criteria && '' !== $criteria;
    }

    /**
     * @template T of Action|Field|Filter
     *
     * @param array<array-key, T> $items
     *
     * @return array<array-key, T>
     */
    private static function sortByPosition(array $items): array
    {
        uasort($items, static fn (Action|Field|Filter $a, Action|Field|Filter $b): int => $a->getPosition() <=> $b->getPosition());

        return $items;
    }
}

if (!class_exists(\Sylius\Component\Grid\Theme\GridThemeEngine::class, false)) {
    class_alias(GridThemeEngine::class, \Sylius\Component\Grid\Theme\GridThemeEngine::class);
}
