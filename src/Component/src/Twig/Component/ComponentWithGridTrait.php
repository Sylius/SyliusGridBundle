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

namespace Sylius\Grid\Twig\Component;

use Pagerfanta\PagerfantaInterface;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Filter;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Pagination\MaxPerPageResolver;
use Sylius\Grid\Pagination\MaxPerPageResolverInterface;
use Sylius\Grid\Parameters;
use Sylius\Grid\Provider\GridProviderInterface;
use Sylius\Grid\Sanitizing\ParametersSanitizer;
use Sylius\Grid\Sanitizing\ParametersSanitizerInterface;
use Sylius\Grid\Symfony\Form\Registry\FormTypeRegistryInterface;
use Sylius\Grid\View\GridView;
use Sylius\Grid\View\GridViewFactoryInterface;
use Sylius\Grid\View\GridViewInterface;
use Sylius\Grid\View\VariablesAwareGridViewFactoryInterface;
use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PreReRender;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\Metadata\UrlMapping;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Symfony\UX\TwigComponent\Attribute\PreMount;

/**
 * The filters can be rendered in a single form (e.g. with the filter templates of the TwigGridRenderer), bound to
 * the "criteria" prop through the names of its fields (e.g. "criteria[search][value]") with data-model="norender|*"
 * and applied with the "applyFilters" action, or as live components (see ComponentWithFilterTrait), or both.
 * The filters form needs the form factory and the filter form type registry, which are autowired.
 *
 * @experimental
 */
trait ComponentWithGridTrait
{
    use ComponentToolsTrait;

    #[ExposeInTemplate(getter: 'getGridView')]
    public GridView $grid;

    #[ExposeInTemplate(getter: 'getFields')]
    public array $fields;

    #[ExposeInTemplate(getter: 'getFilters')]
    public array $filters;

    #[LiveProp(writable: true, url: true, modifier: 'modifyUrlProp')]
    public ?int $page = null;

    /** @var array<string, mixed>|null */
    #[LiveProp(writable: true, url: true, modifier: 'modifyUrlProp')]
    public ?array $criteria = null;

    /** @var array<string, string>|null */
    #[LiveProp(writable: true, url: true, modifier: 'modifyUrlProp')]
    public ?array $sorting = null;

    #[LiveProp(writable: true, url: true, modifier: 'modifyUrlProp')]
    public ?int $limit = null;

    /**
     * The criteria determined by the page (e.g. the author on an author page), which the user cannot change.
     * They always apply, replacing the criteria and the default criteria of their filters, which are not rendered.
     * They are neither part of the "criteria" prop nor of the URL, so they are kept when the filters are reset.
     *
     * @var array<string, mixed>
     */
    #[LiveProp]
    public array $fixedCriteria = [];

    /**
     * The fields determined by the page not to be rendered (e.g. the author on an author page), which the user cannot change.
     * They are not part of the "fields" exposed to the template, and the sorting on them is ignored.
     * They are not part of the URL.
     *
     * @var list<string>
     */
    #[LiveProp]
    public array $hiddenFields = [];

    /**
     * Prefixes the URL parameters of the page, criteria, sorting and limit (e.g. "related_page" with the "related"
     * prefix), so that several grids of the same page do not share them.
     */
    #[LiveProp]
    public ?string $urlPrefix = null;

    /**
     * Whether the page, criteria, sorting and limit are read from and written to the URL.
     */
    #[LiveProp]
    public bool $syncWithUrl = true;

    /**
     * The variables of the page, as the request they come from is not available anymore during the live re-renders.
     * They default to the route parameters of the page the component is mounted on (see captureGridVariables()),
     * and can be passed when mounting the component instead. They resolve the "$name" values and are available as
     * "variables" in the "@=" expressions of the grid configuration, as for the regular grids
     * (see VariablesAwareGridViewInterface).
     *
     * @var array<string, mixed>
     */
    #[LiveProp]
    public array $gridVariables = [];

    private GridProviderInterface $gridProvider;

    private GridViewFactoryInterface $gridViewFactory;

    private ?ParametersSanitizerInterface $parametersSanitizer = null;

    private ?MaxPerPageResolverInterface $maxPerPageResolver = null;

    private ?RequestStack $requestStack = null;

    private ?FormFactoryInterface $filtersFormFactory = null;

    private ?FormTypeRegistryInterface $filterFormTypeRegistry = null;

    /** @var array<string, mixed>|null */
    private ?array $emptyCriteria = null;

    private ?GridViewInterface $cachedGridView = null;

    private ?string $cachedGridViewKey = null;

    /**
     * @internal
     */
    public function modifyUrlProp(LiveProp $liveProp, string $name): LiveProp
    {
        if (!$this->syncWithUrl) {
            return $liveProp->withUrl(false);
        }

        if (null === $this->urlPrefix || '' === $this->urlPrefix) {
            return $liveProp;
        }

        return $liveProp->withUrl(new UrlMapping(as: $this->urlPrefix . '_' . $name));
    }

    /**
     * The enabled fields of the grid, except the hidden ones.
     *
     * @return array<string, Field>
     */
    public function getFields(): array
    {
        return array_filter(
            $this->getGridDefinition()->getEnabledFields(),
            fn (Field $field): bool => !$this->isHiddenField($field->getName()),
        );
    }

    public function getFilters(): array
    {
        return array_filter(
            $this->getGridDefinition()->getEnabledFilters(),
            fn (Filter $filter): bool => !$this->isFixedFilter($filter->getName()),
        );
    }

    /**
     * Uses the route parameters of the page as the grid variables, unless they are passed when mounting the component
     * (an empty array included, to not inherit them).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[PreMount]
    public function captureGridVariables(array $data): array
    {
        if (array_key_exists('gridVariables', $data)) {
            return $data;
        }

        $routeParameters = $this->requestStack?->getCurrentRequest()?->attributes->all('_route_params') ?? [];

        // The route parameters also contain the route defaults (e.g. "_controller"), which must not be exposed in the props
        $data['gridVariables'] = array_filter(
            $routeParameters,
            static fn (int|string $name): bool => is_string($name) && !str_starts_with($name, '_'),
            \ARRAY_FILTER_USE_KEY,
        );

        return $data;
    }

    /**
     * The live component JS cannot write a nested value (e.g. "criteria.search.value") if its parents do not exist.
     * The criteria are therefore initialized with the empty values of the filters form, as ComponentWithFormTrait
     * does with its "formValues", and the given criteria are shaped like the form fields.
     */
    #[PostMount(priority: -10)]
    #[PreReRender]
    public function initializeCriteria(): void
    {
        $emptyCriteria = $this->getEmptyCriteria();
        if ([] === $emptyCriteria) {
            return;
        }

        $criteria = $emptyCriteria;

        // As for the regular grids, the default criteria of the filters apply until criteria are given
        foreach ($this->criteria ?? $this->getDefaultCriteria() as $name => $value) {
            if ($this->isFixedFilter((string) $name)) {
                continue;
            }

            $criteria[$name] = array_key_exists($name, $emptyCriteria) ? self::normalizeCriterion($value, $emptyCriteria[$name]) : $value;
        }

        $this->criteria = $criteria;
    }

    public function getGridView(): GridViewInterface
    {
        $gridDefinition = $this->getGridDefinition();

        // Invalid values coming from the URL (or from the browser) must not break the grid or load all the items at once
        $parameters = $this->getParametersSanitizer()->sanitize($gridDefinition, new Parameters($this->getGridConfig()));

        // The grid view is exposed several times per render (grid, filters, pagination...), it is built again only when its parameters change
        $cacheKey = serialize([$gridDefinition->getCode(), $parameters->all(), $this->gridVariables]);
        if (null !== $this->cachedGridView && $cacheKey === $this->cachedGridViewKey) {
            return $this->cachedGridView;
        }

        $gridView = $this->createGridView($gridDefinition, $parameters);

        $data = $gridView->getData();

        if ($data instanceof PagerfantaInterface) {
            /** @var int|null $limit */
            $limit = $parameters->get('limit');
            /** @var int $page */
            $page = $parameters->get('page', 1);

            $data->setMaxPerPage($this->getMaxPerPageResolver()->resolve($limit, $gridDefinition->getLimits()));
            $data->setCurrentPage($page);

            // Loads the results now, rather than from the template
            $data->getCurrentPageResults();
        }

        $this->cachedGridViewKey = $cacheKey;

        return $this->cachedGridView = $gridView;
    }

    /**
     * Whether a filter has a value. The empty values (e.g. an empty search) and the initial values of the filters
     * form (e.g. the "contains" type of a string filter) are not active criteria.
     */
    public function hasActiveCriteria(): bool
    {
        return [] !== $this->getActiveCriteria();
    }

    /**
     * @return array<string, mixed>
     */
    public function getGridConfig(): array
    {
        $config = [
            'page' => $this->page,
        ];

        // The initial values of the filters form must not filter the grid (e.g. the "contains" type of an empty string filter).
        // Given criteria are always passed, even when none is active, so that the default criteria do not apply again.
        if (null !== $this->criteria) {
            $config['criteria'] = array_replace($this->getActiveCriteria(), $this->fixedCriteria);
        } elseif ([] !== $this->fixedCriteria) {
            // The grid applies the default criteria only when no criteria are given: they are passed with the fixed criteria
            $config['criteria'] = array_replace($this->getDefaultCriteria(), $this->fixedCriteria);
        }

        // The hidden fields cannot be sorted from this component: without any other sorting, the default sorting of the grid applies
        $sorting = array_filter(
            $this->sorting ?? [],
            fn (int|string $name): bool => !$this->isHiddenField((string) $name),
            \ARRAY_FILTER_USE_KEY,
        );
        if ([] !== $sorting) {
            $config['sorting'] = $sorting;
        }

        if (null !== $this->limit) {
            $config['limit'] = $this->limit;
        }

        return $config;
    }

    /**
     * Applies the criteria bound to the filters form.
     */
    #[LiveAction]
    public function applyFilters(): void
    {
        $this->page = 1; // Cause the number of results will change
    }

    #[LiveAction]
    public function resetFilters(): void
    {
        $this->page = null;
        $this->criteria = null;

        // As for the regular grids, the default criteria of the filters apply again: the filter components are
        // given the resulting criteria, so that they display the value of their default criterion, if any.
        $this->initializeCriteria();

        $this->emit('filtersReset', ['criteria' => $this->criteria ?? $this->getDefaultCriteria()]);
    }

    #[LiveAction]
    public function changePage(#[LiveArg] ?int $page): void
    {
        $this->page = $page;
    }

    #[LiveAction]
    public function previousPage(): void
    {
        // Prevent setting zero as page
        if (null === $this->page || $this->page <= 1) {
            return;
        }

        --$this->page;
    }

    #[LiveAction]
    public function nextPage(): void
    {
        $this->page = max(1, $this->page ?? 1) + 1;
    }

    /**
     * Changes the criteria from the grid itself (e.g. when removing an active filter),
     * the filter components are notified so they can update their value.
     */
    #[LiveAction]
    public function changeCriteria(#[LiveArg] ?array $criteria): void
    {
        $this->applyCriteria($criteria);

        $this->emit('criteriaChanged', ['criteria' => $this->criteria]);
    }

    /**
     * Changes the criteria from a filter component. The filter components are not notified,
     * as the filter that emitted the change is already up-to-date (and may still be edited).
     */
    #[LiveListener('filterChanged')]
    public function filterChanged(#[LiveArg] array $newCriteria): void
    {
        $this->applyCriteria(array_merge($this->criteria ?? [], $newCriteria));
    }

    #[LiveAction]
    public function changeSorting(#[LiveArg] ?array $sorting): void
    {
        $this->page = 1; // As the sort links of the regular grids, which do not keep the page
        $this->sorting = $sorting;
    }

    #[LiveAction]
    public function changeLimit(#[LiveArg] ?int $limit): void
    {
        $this->page = 1; // Cause the number of pages will change
        $this->limit = $limit;
    }

    /**
     * @internal
     */
    #[Required]
    public function setGridViewFactory(GridViewFactoryInterface $gridViewFactory): void
    {
        $this->gridViewFactory = $gridViewFactory;
    }

    /**
     * @internal
     */
    #[Required]
    public function setGridProvider(GridProviderInterface $gridProvider): void
    {
        $this->gridProvider = $gridProvider;
    }

    /**
     * @internal
     */
    #[Required]
    public function setParametersSanitizer(ParametersSanitizerInterface $parametersSanitizer): void
    {
        $this->parametersSanitizer = $parametersSanitizer;
    }

    /**
     * @internal
     */
    #[Required]
    public function setMaxPerPageResolver(MaxPerPageResolverInterface $maxPerPageResolver): void
    {
        $this->maxPerPageResolver = $maxPerPageResolver;
    }

    /**
     * @internal
     */
    #[Required]
    public function setRequestStack(RequestStack $requestStack): void
    {
        $this->requestStack = $requestStack;
    }

    /**
     * @internal
     */
    #[Required]
    public function setFiltersFormFactory(FormFactoryInterface $filtersFormFactory): void
    {
        $this->filtersFormFactory = $filtersFormFactory;
    }

    /**
     * @internal
     */
    #[Required]
    public function setFilterFormTypeRegistry(FormTypeRegistryInterface $filterFormTypeRegistry): void
    {
        $this->filterFormTypeRegistry = $filterFormTypeRegistry;
    }

    abstract protected function getGridName(): string;

    /**
     * Builds the grid view from the sanitized parameters. Can be overridden to build it differently
     * (e.g. with a grid view factory which needs more context than the grid variables).
     */
    protected function createGridView(Grid $gridDefinition, Parameters $parameters): GridViewInterface
    {
        if ($this->gridViewFactory instanceof VariablesAwareGridViewFactoryInterface) {
            return $this->gridViewFactory->createWithVariables($gridDefinition, $parameters, $this->gridVariables);
        }

        return $this->gridViewFactory->create($gridDefinition, $parameters);
    }

    /**
     * @param array<string, mixed>|null $criteria
     */
    private function applyCriteria(?array $criteria): void
    {
        $this->page = 1; // Cause the number of results will change
        $this->criteria = $criteria;
    }

    private function getGridDefinition(): Grid
    {
        return $this->gridProvider->get($this->getGridName());
    }

    private function getParametersSanitizer(): ParametersSanitizerInterface
    {
        return $this->parametersSanitizer ??= new ParametersSanitizer($this->getMaxPerPageResolver());
    }

    private function getMaxPerPageResolver(): MaxPerPageResolverInterface
    {
        return $this->maxPerPageResolver ??= new MaxPerPageResolver();
    }

    /**
     * The criteria that are not empty and differ from the initial values of the filters form.
     *
     * @return array<string, mixed>
     */
    private function getActiveCriteria(): array
    {
        $isActive = static function (mixed $value, mixed $initialValue) use (&$isActive): bool {
            if (is_array($value)) {
                foreach ($value as $key => $childValue) {
                    if ($isActive($childValue, is_array($initialValue) ? ($initialValue[$key] ?? null) : null)) {
                        return true;
                    }
                }

                return false;
            }

            $value = self::normalizeScalarCriterion($value);

            return null !== $value && '' !== $value && $value !== self::normalizeScalarCriterion($initialValue);
        };

        $emptyCriteria = $this->getEmptyCriteria();

        return array_filter(
            $this->criteria ?? [],
            fn (mixed $value, int|string $name): bool => !$this->isFixedFilter((string) $name) && $isActive($value, $emptyCriteria[$name] ?? null),
            \ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * The values of the filters form and of the browser can have different types for the same value
     * (e.g. a boolean is "1" or "0" in the form and can be true or false in the criteria, an entity id can be an integer).
     */
    private static function normalizeScalarCriterion(mixed $value): mixed
    {
        return match (true) {
            true === $value => '1',
            false === $value => '0',
            is_int($value) || is_float($value) => (string) $value,
            default => $value,
        };
    }

    /**
     * Shapes a given criterion (e.g. from the URL) like the field of the filters form, so that the field displays it
     * and the live component JS can write into it.
     */
    private static function normalizeCriterion(mixed $value, mixed $emptyValue): mixed
    {
        // A compound field (e.g. the "type" and "value" fields of a string filter)
        if (is_array($emptyValue) && !array_is_list($emptyValue)) {
            if (!is_array($value)) {
                // A scalar is the value of the field, as the StringFilter accepts it (e.g. "?criteria[search]=shirt")
                return is_scalar($value) && array_key_exists('value', $emptyValue) ? array_replace($emptyValue, ['value' => $value]) : $emptyValue;
            }

            foreach ($value as $key => $childValue) {
                $emptyValue[$key] = array_key_exists($key, $emptyValue) ? self::normalizeCriterion($childValue, $emptyValue[$key]) : $childValue;
            }

            return $emptyValue;
        }

        // A field with several values (e.g. a multiple select)
        if (is_array($emptyValue)) {
            return $value;
        }

        // A field with a single value cannot hold an array (e.g. "?criteria[search][value][]=shirt")
        return is_array($value) ? $emptyValue : $value;
    }

    private function isFixedFilter(string $name): bool
    {
        return array_key_exists($name, $this->fixedCriteria);
    }

    private function isHiddenField(string $name): bool
    {
        return in_array($name, $this->hiddenFields, true);
    }

    /**
     * @return array<string, mixed>
     */
    private function getDefaultCriteria(): array
    {
        $defaultCriteria = [];

        foreach ($this->getGridDefinition()->getEnabledFilters() as $filter) {
            if (null !== $filter->getCriteria()) {
                $defaultCriteria[$filter->getName()] = $filter->getCriteria();
            }
        }

        return $defaultCriteria;
    }

    /**
     * @return array<string, mixed>
     */
    private function getEmptyCriteria(): array
    {
        return $this->emptyCriteria ??= $this->createEmptyCriteria();
    }

    /**
     * @return array<string, mixed>
     */
    private function createEmptyCriteria(): array
    {
        // Without the services to build it (e.g. a component that is not autowired), there is no filters form
        if (null === $this->filtersFormFactory || null === $this->filterFormTypeRegistry) {
            return [];
        }

        // The fixed filters are not rendered, so they are not part of the filters form
        $filters = $this->getFilters();
        if ([] === $filters) {
            return [];
        }

        // Same form as the one built by the TwigGridRenderer to render each filter
        $form = $this->filtersFormFactory->createNamed('criteria', FormType::class, null, [
            'allow_extra_fields' => true,
            'csrf_protection' => false,
            'required' => false,
        ]);

        foreach ($filters as $filter) {
            $form->add($filter->getName(), $this->filterFormTypeRegistry->get($filter->getType(), 'default'), $filter->getFormOptions());
        }

        return $this->extractFiltersFormValues($form->createView(), true);
    }

    /**
     * Simplified version of ComponentWithFormTrait::extractFormValues().
     *
     * @return array<string, mixed>
     */
    private function extractFiltersFormValues(FormView $formView, bool $areFilters = false): array
    {
        $values = [];

        foreach ($formView->children as $name => $child) {
            $name = (string) $name;
            $isCompound = $child->vars['compound_data'] ?? $child->vars['compound'] ?? false;

            if ($isCompound && !($child->vars['expanded'] ?? false)) {
                $values[$name] = $this->extractFiltersFormValues($child);

                continue;
            }

            // The value of a filter is applied as soon as it is set: it starts empty, as in the regular grids where the
            // value displayed by the form (e.g. the first choice of a select without placeholder) is not applied until
            // the form is submitted. Only the default criteria of the filters apply at first.
            if ($areFilters) {
                $values[$name] = match (true) {
                    true === ($child->vars['multiple'] ?? false) => [],
                    array_key_exists('checked', $child->vars) => null,
                    default => '',
                };

                continue;
            }

            // A select without placeholder displays its first choice, but the live component JS only writes the value on change
            if ('' === $child->vars['value'] && null !== $firstChoice = $this->getFirstChoiceOfSelectWithoutPlaceholder($child)) {
                $values[$name] = $firstChoice;

                continue;
            }

            if (array_key_exists('checked', $child->vars)) {
                $values[$name] = $child->vars['checked'] ? $child->vars['value'] : null;

                continue;
            }

            $values[$name] = $child->vars['value'];
        }

        return $values;
    }

    /**
     * The value displayed by a select without placeholder (its first choice), null for the other fields.
     */
    private function getFirstChoiceOfSelectWithoutPlaceholder(FormView $formView): ?string
    {
        $choices = $formView->vars['choices'] ?? [];
        $placeholder = $formView->vars['placeholder'] ?? null;

        if (
            !is_array($choices) ||
            [] === $choices ||
            false !== ($formView->vars['expanded'] ?? true) ||
            false !== ($formView->vars['multiple'] ?? true) ||
            is_string($placeholder) ||
            $placeholder instanceof TranslatableInterface
        ) {
            return null;
        }

        $firstChoice = reset($choices);
        if ($firstChoice instanceof ChoiceGroupView) {
            $firstChoice = reset($firstChoice->choices);
        }

        return $firstChoice instanceof ChoiceView ? $firstChoice->value : null;
    }
}

if (!class_exists(\Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait::class, false) && !trait_exists(\Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait::class, false)) {
    class_alias(ComponentWithGridTrait::class, \Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait::class);
}
