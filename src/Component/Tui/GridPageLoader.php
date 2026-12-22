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

use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Provider\GridProviderInterface;
use Sylius\Component\Grid\View\GridViewFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Loads a page of a grid the way the HTML grid does (its driver, its sorting, its field types),
 * then turns every cell into plain text for the terminal.
 *
 * @experimental
 *
 * @phpstan-import-type Column from GridPage
 */
final class GridPageLoader implements GridPageLoaderInterface
{
    private const DEFAULT_LIMIT = 10;

    public function __construct(
        private readonly GridCodesProviderInterface $gridCodesProvider,
        private readonly GridProviderInterface $gridProvider,
        private readonly GridViewFactoryInterface $gridViewFactory,
        private readonly FieldRendererInterface $fieldRenderer,
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?GridFiltersInterface $filters = null,
        private readonly ?DataRefresherInterface $dataRefresher = null,
    ) {
    }

    public function getFilterInputs(string $code, ?array $criteria = null): array
    {
        if (null === $this->filters) {
            return [];
        }

        try {
            $grid = $this->gridProvider->get($code);

            return $this->filters->getInputs($grid, $criteria ?? $this->filters->getDefaultCriteria($grid));
        } catch (\Throwable) {
            return [];
        }
    }

    public function toCriteria(array $inputs, array $values): array
    {
        return $this->filters?->toCriteria($inputs, $values) ?? [];
    }

    public function getGridCodes(): array
    {
        return $this->gridCodesProvider->getCodes();
    }

    public function load(string $code, int $page = 1, ?int $limit = null, ?array $sorting = null, ?array $criteria = null): GridPage
    {
        try {
            $grid = $this->gridProvider->get($code);
        } catch (\Throwable $exception) {
            return new GridPage($code, '', error: HtmlText::toLine($exception->getMessage()));
        }

        $fields = $this->getFields($grid);
        $columns = array_map(fn (Field $field): array => [
            'name' => $field->getName(),
            'label' => $this->translate($field->getLabel()),
            'sortable' => $field->isSortable(),
        ], $fields);

        /** @var array<string, string> $sorting */
        $sorting ??= $grid->getSorting();
        /** @var list<int> $limits */
        $limits = array_values(array_map('intval', $grid->getLimits()));
        $limit = max(1, $limit ?? $limits[0] ?? self::DEFAULT_LIMIT);
        // Without criteria, the grid applies the default ones of its filters
        $parameters = ['page' => max(1, $page), 'limit' => $limit, 'sorting' => $sorting] + (null === $criteria ? [] : ['criteria' => $criteria]);
        $criteria ??= $this->filters?->getDefaultCriteria($grid) ?? [];

        try {
            $this->dataRefresher?->refresh();
            $data = $this->gridViewFactory
                ->create($grid, new Parameters($parameters))
                ->getData()
            ;

            [$items, $page, $pages, $total] = $this->paginate($data, $page, $limit);
        } catch (\Throwable $exception) {
            return new GridPage($code, $grid->getDriver(), $columns, limit: $limit, limits: $limits, sorting: $sorting, error: HtmlText::toLine($exception->getMessage()), criteria: $criteria, filterable: [] !== $grid->getEnabledFilters());
        }

        $rows = [];
        $cellErrors = [];

        foreach ($items as $rowIndex => $item) {
            $row = [];

            foreach ($fields as $columnIndex => $field) {
                try {
                    $row[] = HtmlText::toText($this->fieldRenderer->render($field, $item));
                } catch (\Throwable $exception) {
                    $row[] = '';
                    $cellErrors[$rowIndex][$columnIndex] = HtmlText::toLine($exception->getMessage());
                }
            }

            $rows[] = $row;
        }

        return new GridPage($code, $grid->getDriver(), $columns, $rows, $cellErrors, $page, $pages, $total, $limit, $limits, $sorting, items: $items, criteria: $criteria, filterable: [] !== $grid->getEnabledFilters());
    }

    /**
     * The enabled fields in the order of their position, as the HTML grid shows them.
     *
     * @return list<Field>
     */
    private function getFields(Grid $grid): array
    {
        $fields = array_values($grid->getEnabledFields());
        usort($fields, static fn (Field $first, Field $second): int => $first->getPosition() <=> $second->getPosition());

        return $fields;
    }

    /**
     * @return array{list<mixed>, int, int, int} the items of the page, the page, the number of pages and the number of items
     */
    private function paginate(mixed $data, int $page, int $limit): array
    {
        if ($data instanceof PagerfantaInterface) {
            $data->setMaxPerPage($limit);
            $page = min(max(1, $page), max(1, $data->getNbPages()));
            $data->setCurrentPage($page);

            return [array_values(iterator_to_array($data->getCurrentPageResults(), false)), $page, $data->getNbPages(), $data->getNbResults()];
        }

        $items = is_iterable($data) ? array_values(iterator_to_array((static fn (iterable $data): \Generator => yield from $data)($data), false)) : [];
        $total = count($items);
        $pages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, $page), $pages);

        return [array_slice($items, ($page - 1) * $limit, $limit), $page, $pages, $total];
    }

    private function translate(string $label): string
    {
        return null === $this->translator ? $label : $this->translator->trans($label);
    }
}
