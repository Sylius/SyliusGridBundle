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

use Sylius\Bundle\GridBundle\Command\DebugGridCommand;
use Sylius\Bundle\GridBundle\Command\GridTuiCommand;
use Sylius\Bundle\GridBundle\Maker\MakeGrid;
use Sylius\Bundle\GridBundle\Parser\ActionOptionsParser;
use Sylius\Bundle\GridBundle\Parser\ActionOptionsParserInterface;
use Sylius\Bundle\GridBundle\Parser\OptionsParser;
use Sylius\Bundle\GridBundle\Parser\OptionsParserInterface;
use Sylius\Bundle\GridBundle\Provider\ServiceGridProvider;
use Sylius\Bundle\GridBundle\Registry\GridRegistry;
use Sylius\Bundle\GridBundle\Registry\GridRegistryInterface;
use Sylius\Bundle\GridBundle\Tui\DoctrineDataRefresher;
use Sylius\Bundle\GridBundle\Tui\FieldRenderer;
use Sylius\Bundle\GridBundle\Tui\GridCodesProvider;
use Sylius\Component\Grid\Attribute\AsExpressionFunctionProvider;
use Sylius\Component\Grid\Attribute\AsExpressionVariables;
use Sylius\Component\Grid\Configuration\GridConfigurationExtender;
use Sylius\Component\Grid\Configuration\GridConfigurationExtenderInterface;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandlerInterface;
use Sylius\Component\Grid\Data\DataProvider;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Data\DataSourceProvider;
use Sylius\Component\Grid\Data\DataSourceProviderInterface;
use Sylius\Component\Grid\Data\DriverInterface;
use Sylius\Component\Grid\Data\Provider;
use Sylius\Component\Grid\DataExtractor\DataExtractorInterface;
use Sylius\Component\Grid\DataExtractor\PropertyAccessDataExtractor;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverter;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluator;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface;
use Sylius\Component\Grid\ExpressionLanguage\ExpressionLanguageFactory;
use Sylius\Component\Grid\ExpressionLanguage\VariablesCollectionAggregate;
use Sylius\Component\Grid\FieldTypes\FieldTypeInterface;
use Sylius\Component\Grid\Filtering\FilterInterface;
use Sylius\Component\Grid\Filtering\FiltersApplicator;
use Sylius\Component\Grid\Filtering\FiltersApplicatorInterface;
use Sylius\Component\Grid\Filtering\FiltersCriteriaResolver;
use Sylius\Component\Grid\Filtering\FiltersCriteriaResolverInterface;
use Sylius\Component\Grid\Mutator\GridMutatorCollection;
use Sylius\Component\Grid\Pagination\MaxPerPageResolver;
use Sylius\Component\Grid\Pagination\MaxPerPageResolverInterface;
use Sylius\Component\Grid\Provider\ArrayGridProvider;
use Sylius\Component\Grid\Provider\ChainProvider;
use Sylius\Component\Grid\Provider\GridProviderInterface;
use Sylius\Component\Grid\Sanitizing\ParametersSanitizer;
use Sylius\Component\Grid\Sanitizing\ParametersSanitizerInterface;
use Sylius\Component\Grid\Sorting\Sorter;
use Sylius\Component\Grid\Sorting\SorterInterface;
use Sylius\Component\Grid\Tui\AutocompleteSearch;
use Sylius\Component\Grid\Tui\ChoiceSearchInterface;
use Sylius\Component\Grid\Tui\DataRefresherInterface;
use Sylius\Component\Grid\Tui\FieldRendererInterface;
use Sylius\Component\Grid\Tui\FormInputs;
use Sylius\Component\Grid\Tui\FormInputsInterface;
use Sylius\Component\Grid\Tui\GridBrowser;
use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Sylius\Component\Grid\Tui\GridCodesProviderInterface;
use Sylius\Component\Grid\Tui\GridFilters;
use Sylius\Component\Grid\Tui\GridFiltersInterface;
use Sylius\Component\Grid\Tui\GridPageLoader;
use Sylius\Component\Grid\Tui\GridPageLoaderInterface;
use Sylius\Component\Grid\Tui\ObjectProperties;
use Sylius\Component\Grid\Tui\ObjectPropertiesInterface;
use Sylius\Component\Grid\Validation\FieldValidator;
use Sylius\Component\Grid\Validation\FieldValidatorInterface;
use Sylius\Component\Grid\Validation\SortingParametersValidator;
use Sylius\Component\Grid\Validation\SortingParametersValidatorInterface;
use Sylius\Component\Grid\View\GridViewFactory;
use Sylius\Component\Grid\View\GridViewFactoryInterface;
use Sylius\Component\Grid\View\VariablesResolver;
use Sylius\Component\Grid\View\VariablesResolverInterface;
use Sylius\Component\Registry\ServiceRegistry;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;

return static function (ContainerConfigurator $container) {
    $services = $container->services();
    $container->import('services/field_types.php');
    $container->import('services/filters.php');

    $services->defaults()
        ->public();

    $services->set('sylius.grid.data_extractor.property_access', PropertyAccessDataExtractor::class)
        ->args([service('property_accessor')]);

    $services->alias('sylius_grid.data_extractor.property_access', 'sylius.grid.data_extractor.property_access');
    $services->alias(PropertyAccessDataExtractor::class, 'sylius.grid.data_extractor.property_access');
    $services->alias(DataExtractorInterface::class, 'sylius.grid.data_extractor.property_access');

    $services->set('sylius.grid.array_to_definition_converter', ArrayToDefinitionConverter::class)
        ->args([service('event_dispatcher')]);

    $services->alias('sylius_grid.array_to_definition_converter', 'sylius.grid.array_to_definition_converter');
    $services->alias(ArrayToDefinitionConverterInterface::class, 'sylius.grid.array_to_definition_converter');

    $services->set('sylius.grid.grid_registry', GridRegistry::class)
        ->args([tagged_locator('sylius.grid', indexAttribute: 'name', defaultIndexMethod: 'getName')]);

    $services->alias('sylius_grid.grid_registry', 'sylius.grid.grid_registry');
    $services->alias(GridRegistryInterface::class, 'sylius.grid.grid_registry');

    $services->set('sylius.grid.configuration_extender', GridConfigurationExtender::class);

    $services->alias('sylius_grid.configuration_extender', 'sylius.grid.configuration_extender');
    $services->alias(GridConfigurationExtenderInterface::class, 'sylius.grid.configuration_extender');

    $services->set('sylius.grid.configuration_removals_handler', GridConfigurationRemovalsHandler::class);

    $services->alias('sylius_grid.configuration_removals_handler', 'sylius.grid.configuration_removals_handler');
    $services->alias(GridConfigurationRemovalsHandlerInterface::class, 'sylius.grid.configuration_removals_handler');

    $services->set('sylius.grid.configuration_sorting_handler', GridConfigurationSortingHandler::class);

    $services->alias('sylius_grid.configuration_sorting_handler', 'sylius.grid.configuration_sorting_handler');
    $services->alias(GridConfigurationSortingHandlerInterface::class, 'sylius.grid.configuration_sorting_handler');

    $services->alias('sylius.grid.provider', 'sylius.grid.chain_provider');
    $services->alias('sylius_grid.provider', 'sylius.grid.provider');
    $services->alias(GridProviderInterface::class, 'sylius.grid.provider');

    $services->set('sylius.grid.array_grid_provider', ArrayGridProvider::class)
        ->args([
            service('sylius.grid.array_to_definition_converter'),
            '%sylius.grids_definitions%',
            service('sylius.grid.configuration_extender'),
            service('sylius.grid.configuration_removals_handler'),
            service('sylius.grid.configuration_sorting_handler'),
            service('sylius.grid.mutator_collection'),
        ])
        ->tag('sylius.grid_provider', ['key' => 'array', 'priority' => -200]);

    $services->alias('sylius_grid.array_grid_provider', 'sylius.grid.array_grid_provider');
    $services->alias(ArrayGridProvider::class, 'sylius.grid.array_grid_provider');

    $services->set('sylius.grid.service_grid_provider', ServiceGridProvider::class)
        ->args([
            service('sylius.grid.array_to_definition_converter'),
            service('sylius.grid.grid_registry'),
            service('sylius.grid.configuration_extender'),
            service('sylius.grid.configuration_removals_handler'),
            service('sylius.grid.configuration_sorting_handler'),
            service('sylius.grid.mutator_collection'),
        ])
        ->tag('sylius.grid_provider', ['key' => 'service', 'priority' => -100]);

    $services->alias('sylius_grid.service_grid_provider', 'sylius.grid.service_grid_provider');
    $services->alias(ServiceGridProvider::class, 'sylius.grid.service_grid_provider');

    $services->set('sylius.grid.chain_provider', ChainProvider::class)
        ->args([tagged_iterator('sylius.grid_provider')]);

    $services->alias('sylius_grid.chain_provider', 'sylius.grid.chain_provider');
    $services->alias(ChainProvider::class, 'sylius.grid.chain_provider');

    $services->set('sylius.grid.view_factory', GridViewFactory::class)
        ->args([
            service('sylius.grid.data_provider'),
            service('sylius.grid.variables_resolver'),
        ]);

    $services->alias('sylius_grid.view_factory', 'sylius.grid.view_factory');
    $services->alias(GridViewFactoryInterface::class, 'sylius.grid.view_factory');

    $services->set('sylius.grid.data_provider', DataProvider::class)
        ->args([
            service('sylius.grid.data_source_provider'),
            service('sylius.grid.filters_applicator'),
            service('sylius.grid.sorter'),
        ]);

    $services->alias('sylius_grid.data_provider', 'sylius.grid.data_provider');
    $services->alias(DataProviderInterface::class, 'sylius.grid.data_provider');

    $services->set(Provider::class)
        ->decorate('sylius.grid.data_provider')
        ->args([
            tagged_locator('sylius.grid_data_provider'),
            service('.inner'),
        ]);

    $services->set('sylius.grid.filters_criteria_resolver', FiltersCriteriaResolver::class);

    $services->alias('sylius_grid.filters_criteria_resolver', 'sylius.grid.filters_criteria_resolver');
    $services->alias(FiltersCriteriaResolverInterface::class, 'sylius.grid.filters_criteria_resolver');

    $services->set('sylius.grid.filters_applicator', FiltersApplicator::class)
        ->args([
            service('sylius.registry.grid_filter'),
            service('sylius.grid.filters_criteria_resolver'),
        ]);

    $services->alias('sylius_grid.filters_applicator', 'sylius.grid.filters_applicator');
    $services->alias(FiltersApplicatorInterface::class, 'sylius.grid.filters_applicator');

    $services->set('sylius.grid.sorter.validator', SortingParametersValidator::class);

    $services->alias('sylius_grid.sorter.validator', 'sylius.grid.sorter.validator');
    $services->alias(SortingParametersValidatorInterface::class, 'sylius.grid.sorter.validator');

    $services->set('sylius.grid.field.validator', FieldValidator::class);

    $services->alias('sylius_grid.field.validator', 'sylius.grid.field.validator');
    $services->alias(FieldValidatorInterface::class, 'sylius.grid.field.validator');

    $services->set('sylius.grid.sorter', Sorter::class)
        ->args([
            service('sylius.grid.sorter.validator'),
            service('sylius.grid.field.validator'),
        ]);

    $services->alias('sylius_grid.sorter', 'sylius.grid.sorter');
    $services->alias(SorterInterface::class, 'sylius.grid.sorter');

    $services->set('sylius.grid.max_per_page_resolver', MaxPerPageResolver::class);

    $services->alias('sylius_grid.max_per_page_resolver', 'sylius.grid.max_per_page_resolver');
    $services->alias(MaxPerPageResolverInterface::class, 'sylius.grid.max_per_page_resolver');

    $services->set('sylius.grid.parameters_sanitizer', ParametersSanitizer::class)
        ->args([
            service('sylius.grid.max_per_page_resolver'),
        ]);

    $services->alias('sylius_grid.parameters_sanitizer', 'sylius.grid.parameters_sanitizer');
    $services->alias(ParametersSanitizerInterface::class, 'sylius.grid.parameters_sanitizer');

    $services->set(DataSourceProviderInterface::class, DataSourceProvider::class)
        ->args([service('sylius.registry.grid_driver')]);

    $services->alias('sylius.grid.data_source_provider', DataSourceProviderInterface::class);

    $services->alias('sylius_grid.data_source_provider', 'sylius.grid.data_source_provider');

    $services->set('sylius.registry.grid_driver', ServiceRegistry::class)
        ->args([
            DriverInterface::class,
            'grid driver',
        ]);

    $services->alias('sylius_grid.registry.driver', 'sylius.registry.grid_driver');

    $services->set('sylius.registry.grid_filter', ServiceRegistry::class)
        ->args([
            FilterInterface::class,
            'grid filter',
        ]);

    $services->alias('sylius_grid.registry.filter', 'sylius.registry.grid_filter');

    $services->set('sylius.registry.grid_field', ServiceRegistry::class)
        ->args([
            FieldTypeInterface::class,
            'grid field',
        ]);

    $services->alias('sylius_grid.registry.field', 'sylius.registry.grid_field');

    $services->set('sylius.grid.maker', MakeGrid::class)
        ->args([service('doctrine')->nullOnInvalid()])
        ->tag('maker.command');

    $services->alias('sylius_grid.maker', 'sylius.grid.maker');
    $services->alias(MakeGrid::class, 'sylius.grid.maker');

    $services->set('sylius.grid.console.command.grid_debug', DebugGridCommand::class)
        ->args([
            service('sylius.grid.provider'),
            tagged_locator('sylius.grid'),
            '%sylius.grids_definitions%',
        ])
        ->tag('console.command');

    $services->alias('sylius_grid.console.command.grid_debug', 'sylius.grid.console.command.grid_debug');

    $services->set('sylius_grid.tui.grid_codes_provider', GridCodesProvider::class)
        ->args([
            tagged_locator('sylius.grid'),
            '%sylius.grids_definitions%',
        ]);

    $services->alias(GridCodesProviderInterface::class, 'sylius_grid.tui.grid_codes_provider');

    $services->set('sylius_grid.tui.field_renderer', FieldRenderer::class)
        ->args([
            service('sylius.registry.grid_field'),
            service('sylius.grid.options_parser'),
        ]);

    $services->alias(FieldRendererInterface::class, 'sylius_grid.tui.field_renderer');

    $services->set('sylius_grid.tui.choice_search', AutocompleteSearch::class)
        ->args([
            service('ux.autocomplete.autocompleter_registry')->nullOnInvalid(),
            service('ux.autocomplete.results_executor')->nullOnInvalid(),
        ]);

    $services->alias(ChoiceSearchInterface::class, 'sylius_grid.tui.choice_search');

    $services->set('sylius_grid.tui.form_inputs', FormInputs::class)
        ->args([
            service('translator')->nullOnInvalid(),
            service('sylius_grid.tui.choice_search'),
        ]);

    $services->alias(FormInputsInterface::class, 'sylius_grid.tui.form_inputs');

    $services->set('sylius_grid.tui.filters', GridFilters::class)
        ->args([
            service('form.factory')->nullOnInvalid(),
            service('sylius.form_registry.grid_filter'),
            service('sylius_grid.tui.form_inputs'),
        ]);

    $services->alias(GridFiltersInterface::class, 'sylius_grid.tui.filters');

    $services->set('sylius_grid.tui.data_refresher', DoctrineDataRefresher::class)
        ->args([service('doctrine')->nullOnInvalid()]);

    $services->alias(DataRefresherInterface::class, 'sylius_grid.tui.data_refresher');

    $services->set('sylius_grid.tui.page_loader', GridPageLoader::class)
        ->args([
            service('sylius_grid.tui.grid_codes_provider'),
            service('sylius.grid.provider'),
            service('sylius.grid.view_factory'),
            service('sylius_grid.tui.field_renderer'),
            service('translator')->nullOnInvalid(),
            service('sylius_grid.tui.filters'),
            service('sylius_grid.tui.data_refresher'),
        ]);

    $services->alias(GridPageLoaderInterface::class, 'sylius_grid.tui.page_loader');

    $services->set('sylius_grid.tui.object_properties', ObjectProperties::class)
        ->args([service('property_accessor')]);

    $services->alias(ObjectPropertiesInterface::class, 'sylius_grid.tui.object_properties');

    $services->set('sylius_grid.tui.browser', GridBrowser::class)
        ->args([
            service('sylius_grid.tui.page_loader'),
            service('sylius_grid.tui.object_properties'),
        ]);

    $services->alias(GridBrowserInterface::class, 'sylius_grid.tui.browser');

    $services->set('sylius_grid.console.command.grid_tui', GridTuiCommand::class)
        ->args([service('sylius_grid.tui.browser')])
        ->tag('console.command');

    $services->set('sylius.grid.options_parser', OptionsParser::class)
        ->private();

    $services->alias('sylius_grid.options_parser', 'sylius.grid.options_parser')
        ->private();
    $services->alias(OptionsParserInterface::class, 'sylius.grid.options_parser')
        ->private();

    $services->set('sylius.grid.action_options_parser', ActionOptionsParser::class)
        ->private()
        ->args([
            service('property_accessor'),
            service('sylius.grid.variables_resolver'),
        ]);

    $services->alias('sylius_grid.action_options_parser', 'sylius.grid.action_options_parser')
        ->private();
    $services->alias(ActionOptionsParserInterface::class, 'sylius.grid.action_options_parser')
        ->private();

    $services->set('sylius.grid.mutator_collection', GridMutatorCollection::class)
        ->private();

    $services->alias('sylius_grid.mutator_collection', 'sylius.grid.mutator_collection')
        ->private();

    $services->set('sylius.grid.variables_resolver', VariablesResolver::class)
        ->private()
        ->args([service('sylius.grid.expression_evaluator')->nullOnInvalid()]);

    $services->alias('sylius_grid.variables_resolver', 'sylius.grid.variables_resolver')
        ->private();
    $services->alias(VariablesResolverInterface::class, 'sylius.grid.variables_resolver')
        ->private();

    if (!class_exists(ExpressionLanguage::class)) {
        return;
    }

    $services->set('sylius.grid.expression_language.factory', ExpressionLanguageFactory::class)
        ->private()
        ->args([tagged_iterator(AsExpressionFunctionProvider::SERVICE_TAG)]);

    $services->alias('sylius_grid.expression_language.factory', 'sylius.grid.expression_language.factory')
        ->private();

    $services->set('sylius.grid.expression_language', ExpressionLanguage::class)
        ->private()
        ->factory(service('sylius.grid.expression_language.factory'));

    $services->alias('sylius_grid.expression_language', 'sylius.grid.expression_language')
        ->private();

    $services->set('sylius.grid.expression_language.variables', VariablesCollectionAggregate::class)
        ->private()
        ->args([tagged_iterator(AsExpressionVariables::SERVICE_TAG)]);

    $services->alias('sylius_grid.expression_language.variables', 'sylius.grid.expression_language.variables')
        ->private();

    $services->set('sylius.grid.expression_evaluator', ExpressionEvaluator::class)
        ->private()
        ->args([
            service('sylius.grid.expression_language'),
            service('sylius.grid.expression_language.variables'),
        ]);

    $services->alias('sylius_grid.expression_evaluator', 'sylius.grid.expression_evaluator')
        ->private();
    $services->alias(ExpressionEvaluatorInterface::class, 'sylius.grid.expression_evaluator')
        ->private();
};
