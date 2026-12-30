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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sylius\Grid\Filter\BooleanFilter;
use Sylius\Grid\Filter\DateFilter;
use Sylius\Grid\Filter\EntityFilter;
use Sylius\Grid\Filter\ExistsFilter;
use Sylius\Grid\Filter\NumericRangeFilter;
use Sylius\Grid\Filter\SelectFilter;
use Sylius\Grid\Filter\StringFilter;
use Sylius\Grid\Storage\FilterStorageInterface;
use Sylius\Grid\Storage\SessionFilterStorage;
use Sylius\Grid\Symfony\Form\Registry\FormTypeRegistry;
use Sylius\Grid\Symfony\Form\Registry\FormTypeRegistryInterface;
use Sylius\Grid\Symfony\Form\Type\Filter\BooleanFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\DateFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\EntityFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\EnumFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\ExistsFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\NumericRangeFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\SelectFilterType;
use Sylius\Grid\Symfony\Form\Type\Filter\StringFilterType;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid.filter_storage.session', SessionFilterStorage::class)
        ->private()
        ->args([service('request_stack')]);

    $services->alias('sylius_grid.filter_storage.session', 'sylius.grid.filter_storage.session')
        ->private();
    $services->alias('sylius.grid.filter_storage', 'sylius.grid.filter_storage.session');

    $services->alias('sylius_grid.filter_storage', 'sylius.grid.filter_storage');
    $services->alias(FilterStorageInterface::class, 'sylius.grid.filter_storage');

    $services->set('sylius.form_registry.grid_filter', FormTypeRegistry::class)
        ->private();

    $services->alias('sylius_grid.form_registry.filter', 'sylius.form_registry.grid_filter')
        ->private();
    $services->alias(FormTypeRegistryInterface::class, 'sylius.form_registry.grid_filter');

    $services->set('sylius.grid_filter.string', StringFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'string', 'form_type' => StringFilterType::class]);

    $services->alias('sylius_grid.filter.string', 'sylius.grid_filter.string');
    $services->alias(StringFilter::class, 'sylius.grid_filter.string');

    // Kept under its former id until 2.0, so that the applications decorating or overriding it keep working
    $services->set('Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\StringFilterType', StringFilterType::class)
        ->tag('form.type');

    $services->alias(StringFilterType::class, 'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\StringFilterType');
    $services->alias('sylius.form.type.grid_filter.string', 'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\StringFilterType');

    $services->alias('sylius_grid.form.type.filter.string', 'sylius.form.type.grid_filter.string');

    $services->set('sylius.grid_filter.boolean', BooleanFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'boolean', 'form_type' => BooleanFilterType::class]);

    $services->alias('sylius_grid.filter.boolean', 'sylius.grid_filter.boolean');
    $services->alias(BooleanFilter::class, 'sylius.grid_filter.boolean');

    $services->set('sylius.form.type.grid_filter.boolean', BooleanFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.boolean', 'sylius.form.type.grid_filter.boolean');
    $services->alias(BooleanFilterType::class, 'sylius.form.type.grid_filter.boolean');

    $services->set('sylius.grid_filter.date', DateFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'date', 'form_type' => DateFilterType::class]);

    $services->alias('sylius_grid.filter.date', 'sylius.grid_filter.date');
    $services->alias(DateFilter::class, 'sylius.grid_filter.date');

    $services->set('sylius.form.type.grid_filter.date', DateFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.date', 'sylius.form.type.grid_filter.date');
    $services->alias(DateFilterType::class, 'sylius.form.type.grid_filter.date');

    $services->set('sylius.grid_filter.entity', EntityFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'entity', 'form_type' => EntityFilterType::class]);

    $services->alias('sylius_grid.filter.entity', 'sylius.grid_filter.entity');
    $services->alias(EntityFilter::class, 'sylius.grid_filter.entity');

    $services->set('sylius.form.type.grid_filter.entity', EntityFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.entity', 'sylius.form.type.grid_filter.entity');
    $services->alias(EntityFilterType::class, 'sylius.form.type.grid_filter.entity');

    $services->set('sylius.grid_filter.exists', ExistsFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'exists', 'form_type' => ExistsFilterType::class]);

    $services->alias('sylius_grid.filter.exists', 'sylius.grid_filter.exists');
    $services->alias(ExistsFilter::class, 'sylius.grid_filter.exists');

    $services->set('sylius.form.type.grid_filter.exists', ExistsFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.exists', 'sylius.form.type.grid_filter.exists');
    $services->alias(ExistsFilterType::class, 'sylius.form.type.grid_filter.exists');

    // Kept under its former id until 2.0, so that the applications decorating or overriding it keep working
    $services->set('Sylius\\Component\\Grid\\Filter\\NumericRangeFilter', NumericRangeFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'numeric_range', 'form_type' => NumericRangeFilterType::class]);

    $services->alias(NumericRangeFilter::class, 'Sylius\\Component\\Grid\\Filter\\NumericRangeFilter');
    $services->alias('sylius.grid_filter.numeric_range', 'Sylius\\Component\\Grid\\Filter\\NumericRangeFilter');

    $services->alias('sylius_grid.filter.numeric_range', 'sylius.grid_filter.numeric_range');

    $services->set('sylius.form.type.grid_filter.numeric_range', NumericRangeFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.numeric_range', 'sylius.form.type.grid_filter.numeric_range');
    $services->alias(NumericRangeFilterType::class, 'sylius.form.type.grid_filter.numeric_range');

    $services->set('sylius.grid_filter.select', SelectFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'select', 'form_type' => SelectFilterType::class]);

    $services->alias('sylius_grid.filter.select', 'sylius.grid_filter.select');
    $services->alias(SelectFilter::class, 'sylius.grid_filter.select');

    $services->set('sylius.form.type.grid_filter.select', SelectFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.select', 'sylius.form.type.grid_filter.select');
    $services->alias(SelectFilterType::class, 'sylius.form.type.grid_filter.select');

    $services->set('sylius.grid_filter.enum', SelectFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'enum', 'form_type' => EnumFilterType::class]);

    $services->alias('sylius_grid.filter.enum', 'sylius.grid_filter.enum');

    $services->set('sylius.form.type.grid_filter.enum', EnumFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.enum', 'sylius.form.type.grid_filter.enum');
    $services->alias(EnumFilterType::class, 'sylius.form.type.grid_filter.enum');
};
