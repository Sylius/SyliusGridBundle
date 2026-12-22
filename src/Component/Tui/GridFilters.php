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

use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Filter\StringFilter;
use Sylius\Component\Grid\Symfony\Form\Registry\FormTypeRegistryInterface;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

/**
 * The filters of a grid as inputs for a terminal, read from their forms the way the HTML grid builds them,
 * and the criteria their values make: any filter with a form works, the custom ones too.
 *
 * @experimental
 */
final class GridFilters implements GridFiltersInterface
{
    /** The operators of a string filter that need a value */
    private const VALUE_OPERATORS = [
        StringFilter::TYPE_EQUAL,
        StringFilter::TYPE_NOT_EQUAL,
        StringFilter::TYPE_CONTAINS,
        StringFilter::TYPE_NOT_CONTAINS,
        StringFilter::TYPE_STARTS_WITH,
        StringFilter::TYPE_ENDS_WITH,
        StringFilter::TYPE_MEMBER_OF,
        StringFilter::TYPE_IN,
        StringFilter::TYPE_NOT_IN,
    ];

    public function __construct(
        private readonly ?FormFactoryInterface $formFactory,
        private readonly ?FormTypeRegistryInterface $formTypeRegistry,
        private readonly FormInputsInterface $formInputs = new FormInputs(),
    ) {
    }

    public function getDefaultCriteria(Grid $grid): array
    {
        $criteria = [];

        foreach ($grid->getEnabledFilters() as $name => $filter) {
            if (null !== $filter->getCriteria()) {
                $criteria[$name] = $filter->getCriteria();
            }
        }

        return $criteria;
    }

    public function getInputs(Grid $grid, array $criteria): array
    {
        if (null === $this->formFactory || null === $this->formTypeRegistry) {
            return [];
        }

        $filters = array_values($grid->getEnabledFilters());
        usort($filters, static fn (Filter $first, Filter $second): int => $first->getPosition() <=> $second->getPosition());

        $form = $this->formFactory->createNamed('criteria', FormType::class, [], [
            'allow_extra_fields' => true,
            'csrf_protection' => false,
            'required' => false,
        ]);
        $labels = [];

        foreach ($filters as $filter) {
            $form->add($filter->getName(), $this->formTypeRegistry->get($filter->getType(), 'default'), $filter->getFormOptions());
            /** @var string|null $label */
            $label = $filter->getLabel();
            // The label of a filter is its name when none is configured
            $labels[$filter->getName()] = null === $label || $label === $filter->getName() ? $this->formInputs->humanize($filter->getName()) : $this->formInputs->translate($label);
        }

        foreach ($form as $name => $child) {
            if (array_key_exists($name, $criteria)) {
                $criteria[$name] = $this->normalizeCriterion($child, $criteria[$name]);
            }
        }

        $form->submit($criteria);

        return $this->formInputs->fromView($form->createView(), $labels);
    }

    public function toCriteria(array $inputs, array $values): array
    {
        $criteria = $this->formInputs->toData($inputs, $values, false);
        $keys = array_map(static fn (FormInput $input): string => $input->getKey(), $inputs);

        // A string filter left with an operator alone ("contains" without a value) filters nothing, unless the operator needs no value
        foreach ($criteria as $name => $value) {
            if (
                is_array($value) &&
                ['type'] === array_keys($value) &&
                in_array($value['type'], self::VALUE_OPERATORS, true) &&
                in_array($name . '.value', $keys, true)
            ) {
                unset($criteria[$name]);
            }
        }

        return $criteria;
    }

    /**
     * A criterion as a browser submits it to its field: the default criteria of a filter may be a boolean, which a form
     * takes for a missing value when false, or the value alone of a filter with several fields ("shirt" for a string filter).
     *
     * @param FormInterface<mixed> $form
     */
    private function normalizeCriterion(FormInterface $form, mixed $criterion): mixed
    {
        if (is_array($criterion)) {
            foreach ($criterion as $name => $value) {
                if ($form->has((string) $name)) {
                    $criterion[$name] = $this->normalizeCriterion($form->get((string) $name), $value);
                }
            }

            return $criterion;
        }

        if (is_scalar($criterion) && $form->has('value')) {
            return ['value' => $this->normalizeCriterion($form->get('value'), $criterion)];
        }

        // An unchecked checkbox is not submitted
        if (false === $criterion && $form->getConfig()->getType()->getInnerType() instanceof CheckboxType) {
            return null;
        }

        return is_bool($criterion) ? ($criterion ? '1' : '0') : $criterion;
    }
}
