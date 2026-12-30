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

namespace Sylius\Grid\Tests\Unit\Symfony\DependencyInjection;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Grid\Data\DataSourceProvider;
use Sylius\Grid\Data\Provider;
use Sylius\Grid\Filter\NumericRangeFilter;
use Sylius\Grid\Symfony\DependencyInjection\SyliusGridExtension;
use Sylius\UiTranslations\Symfony\SyliusUiTranslationsBundle;
use Symfony\Bundle\FrameworkBundle\DependencyInjection\FrameworkExtension;
use Symfony\Bundle\TwigBundle\TwigBundle;

final class SyliusGridExtensionTest extends AbstractExtensionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container->setParameter('kernel.bundles', ['TwigBundle' => TwigBundle::class]);
    }

    #[Test]
    public function it_does_not_register_the_twig_services_when_the_twig_bundle_is_not_registered(): void
    {
        $this->container->setParameter('kernel.bundles', []);

        $this->load();

        $this->assertContainerBuilderNotHasService('sylius.grid.renderer.twig');
        $this->assertContainerBuilderNotHasService('sylius_grid.theme_engine');
    }

    #[Test]
    public function it_sets_configured_grids_as_parameter(): void
    {
        $this->load([
            'grids' => [
                'sylius_admin_tax_category' => [
                    'driver' => [
                        'name' => 'doctrine/orm',
                        'options' => [
                            'class' => 'Sylius\Component\Taxation\Model\TaxCategory',
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius.grids_definitions', [
            'sylius_admin_tax_category' => [
                'driver' => [
                    'name' => 'doctrine/orm',
                    'options' => [
                        'class' => 'Sylius\Component\Taxation\Model\TaxCategory',
                    ],
                ],
                'sorting' => [],
                'limits' => [10, 25, 50],
                'fields' => [],
                'filters' => [],
                'actions' => [],
            ],
        ]);
    }

    #[Test]
    public function it_loads_the_ui_translations_when_their_bundle_is_not_registered(): void
    {
        $this->container->registerExtension(new FrameworkExtension());
        $this->container->setParameter('kernel.bundles', []);

        (new SyliusGridExtension())->prepend($this->container);

        $this->assertSame(
            [['translator' => ['paths' => [(new SyliusUiTranslationsBundle())->getPath() . '/translations']]]],
            $this->container->getExtensionConfig('framework'),
        );
    }

    #[Test]
    public function it_does_not_load_the_ui_translations_again_when_their_bundle_is_registered(): void
    {
        $this->container->registerExtension(new FrameworkExtension());
        $this->container->setParameter('kernel.bundles', ['SyliusUiTranslationsBundle' => SyliusUiTranslationsBundle::class]);

        (new SyliusGridExtension())->prepend($this->container);

        $this->assertSame([], $this->container->getExtensionConfig('framework'));
    }

    #[Test]
    public function it_aliases_default_services(): void
    {
        $this->load([]);

        $this->assertContainerBuilderHasAlias('sylius.grid.renderer', 'sylius.grid.renderer.twig');
        $this->assertContainerBuilderHasAlias('sylius.grid.data_extractor', 'sylius.grid.data_extractor.property_access');
    }

    #[Test]
    #[DataProvider('provideSyliusGridServiceIds')]
    public function it_aliases_sylius_grid_service_ids_to_the_current_ones(string $newId, string $currentId): void
    {
        $this->load([]);

        $this->assertContainerBuilderHasAlias($newId, $currentId);
    }

    /** @return iterable<array{string, string}> */
    public static function provideSyliusGridServiceIds(): iterable
    {
        yield ['sylius_grid.action_options_parser', 'sylius.grid.action_options_parser'];
        yield ['sylius_grid.array_grid_provider', 'sylius.grid.array_grid_provider'];
        yield ['sylius_grid.array_to_definition_converter', 'sylius.grid.array_to_definition_converter'];
        yield ['sylius_grid.bulk_action_renderer', 'sylius.grid.bulk_action_renderer'];
        yield ['sylius_grid.bulk_action_renderer.twig', 'sylius.grid.bulk_action_renderer.twig'];
        yield ['sylius_grid.chain_provider', 'sylius.grid.chain_provider'];
        yield ['sylius_grid.configuration_extender', 'sylius.grid.configuration_extender'];
        yield ['sylius_grid.configuration_removals_handler', 'sylius.grid.configuration_removals_handler'];
        yield ['sylius_grid.configuration_sorting_handler', 'sylius.grid.configuration_sorting_handler'];
        yield ['sylius_grid.console.command.grid_debug', 'sylius.grid.console.command.grid_debug'];
        yield ['sylius_grid.data_extractor', 'sylius.grid.data_extractor'];
        yield ['sylius_grid.data_extractor.property_access', 'sylius.grid.data_extractor.property_access'];
        yield ['sylius_grid.data_provider', 'sylius.grid.data_provider'];
        yield ['sylius_grid.data_source_provider', 'sylius.grid.data_source_provider'];
        yield ['sylius_grid.driver.doctrine.dbal', 'sylius.grid_driver.doctrine.dbal'];
        yield ['sylius_grid.driver.doctrine.orm', 'sylius.grid_driver.doctrine.orm'];
        yield ['sylius_grid.expression_evaluator', 'sylius.grid.expression_evaluator'];
        yield ['sylius_grid.expression_language', 'sylius.grid.expression_language'];
        yield ['sylius_grid.expression_language.factory', 'sylius.grid.expression_language.factory'];
        yield ['sylius_grid.expression_language.variables', 'sylius.grid.expression_language.variables'];
        yield ['sylius_grid.field.validator', 'sylius.grid.field.validator'];
        yield ['sylius_grid.field_type.callable', 'sylius.grid_field.callable'];
        yield ['sylius_grid.field_type.datetime', 'sylius.grid_field.datetime'];
        yield ['sylius_grid.field_type.enum', 'sylius.grid_field.enum'];
        yield ['sylius_grid.field_type.string', 'sylius.grid_field.string'];
        yield ['sylius_grid.field_type.twig', 'sylius.grid_field.twig'];
        yield ['sylius_grid.filter.boolean', 'sylius.grid_filter.boolean'];
        yield ['sylius_grid.filter.date', 'sylius.grid_filter.date'];
        yield ['sylius_grid.filter.entity', 'sylius.grid_filter.entity'];
        yield ['sylius_grid.filter.enum', 'sylius.grid_filter.enum'];
        yield ['sylius_grid.filter.exists', 'sylius.grid_filter.exists'];
        yield ['sylius_grid.filter.numeric_range', 'sylius.grid_filter.numeric_range'];
        yield ['sylius_grid.filter.select', 'sylius.grid_filter.select'];
        yield ['sylius_grid.filter.string', 'sylius.grid_filter.string'];
        yield ['sylius_grid.filter_storage', 'sylius.grid.filter_storage'];
        yield ['sylius_grid.filter_storage.session', 'sylius.grid.filter_storage.session'];
        yield ['sylius_grid.filters_applicator', 'sylius.grid.filters_applicator'];
        yield ['sylius_grid.filters_criteria_resolver', 'sylius.grid.filters_criteria_resolver'];
        yield ['sylius_grid.form.type.filter.boolean', 'sylius.form.type.grid_filter.boolean'];
        yield ['sylius_grid.form.type.filter.date', 'sylius.form.type.grid_filter.date'];
        yield ['sylius_grid.form.type.filter.entity', 'sylius.form.type.grid_filter.entity'];
        yield ['sylius_grid.form.type.filter.enum', 'sylius.form.type.grid_filter.enum'];
        yield ['sylius_grid.form.type.filter.exists', 'sylius.form.type.grid_filter.exists'];
        yield ['sylius_grid.form.type.filter.numeric_range', 'sylius.form.type.grid_filter.numeric_range'];
        yield ['sylius_grid.form.type.filter.select', 'sylius.form.type.grid_filter.select'];
        yield ['sylius_grid.form.type.filter.string', 'sylius.form.type.grid_filter.string'];
        yield ['sylius_grid.form_registry.filter', 'sylius.form_registry.grid_filter'];
        yield ['sylius_grid.grid_registry', 'sylius.grid.grid_registry'];
        yield ['sylius_grid.maker', 'sylius.grid.maker'];
        yield ['sylius_grid.max_per_page_resolver', 'sylius.grid.max_per_page_resolver'];
        yield ['sylius_grid.mutator_collection', 'sylius.grid.mutator_collection'];
        yield ['sylius_grid.options_parser', 'sylius.grid.options_parser'];
        yield ['sylius_grid.parameters_sanitizer', 'sylius.grid.parameters_sanitizer'];
        yield ['sylius_grid.provider', 'sylius.grid.provider'];
        yield ['sylius_grid.registry.driver', 'sylius.registry.grid_driver'];
        yield ['sylius_grid.registry.field', 'sylius.registry.grid_field'];
        yield ['sylius_grid.registry.filter', 'sylius.registry.grid_filter'];
        yield ['sylius_grid.renderer', 'sylius.grid.renderer'];
        yield ['sylius_grid.renderer.twig', 'sylius.grid.renderer.twig'];
        yield ['sylius_grid.service_grid_provider', 'sylius.grid.service_grid_provider'];
        yield ['sylius_grid.sorter', 'sylius.grid.sorter'];
        yield ['sylius_grid.sorter.validator', 'sylius.grid.sorter.validator'];
        yield ['sylius_grid.twig.extension.bulk_action_grid', 'sylius.twig.extension.bulk_action_grid'];
        yield ['sylius_grid.twig.extension.grid', 'sylius.twig.extension.grid'];
        yield ['sylius_grid.variables_resolver', 'sylius.grid.variables_resolver'];
        yield ['sylius_grid.view_factory', 'sylius.grid.view_factory'];
    }

    #[Test]
    public function it_always_defines_template_parameters(): void
    {
        $this->load([]);

        $this->assertContainerBuilderHasParameter('sylius.grid.templates.filter', []);
        $this->assertContainerBuilderHasParameter('sylius.grid.templates.action', []);
    }

    #[Test]
    public function it_sets_filter_templates_as_parameters(): void
    {
        $this->load([
            'templates' => [
                'filter' => [
                    'string' => 'Grid/Filter/string.html.twig',
                    'date' => 'Grid/Filter/date.html.twig',
                ],
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius.grid.templates.filter', [
            'string' => 'Grid/Filter/string.html.twig',
            'date' => 'Grid/Filter/date.html.twig',
        ]);
    }

    #[Test]
    public function it_sets_action_templates_as_parameters(): void
    {
        $this->load([
            'templates' => [
                'action' => [
                    'create' => 'Grid/Filter/create.html.twig',
                    'update' => 'Grid/Filter/update.html.twig',
                ],
            ],
        ]);

        $this->assertContainerBuilderHasParameter('sylius.grid.templates.action', [
            'create' => 'Grid/Filter/create.html.twig',
            'update' => 'Grid/Filter/update.html.twig',
        ]);
    }

    #[Test]
    public function it_keeps_the_services_named_after_a_class_under_their_former_id(): void
    {
        $this->load();

        foreach ([
            'Data\DataSourceProviderInterface' => DataSourceProvider::class,
            'Data\Provider' => Provider::class,
            'Filter\NumericRangeFilter' => NumericRangeFilter::class,
        ] as $name => $class) {
            $this->assertContainerBuilderHasService('Sylius\Component\Grid\\' . $name, $class);
            $this->assertContainerBuilderHasAlias('Sylius\Grid\\' . $name, 'Sylius\Component\Grid\\' . $name);
        }

        $this->assertContainerBuilderHasAlias('sylius.grid.data_source_provider', 'Sylius\Component\Grid\Data\DataSourceProviderInterface');
        $this->assertContainerBuilderHasAlias('sylius.grid_filter.numeric_range', 'Sylius\Component\Grid\Filter\NumericRangeFilter');
    }

    #[Test]
    public function it_keeps_the_targets_of_the_aliases_named_after_a_class(): void
    {
        $this->load();

        $aliases = $this->container->getParameter('.sylius_grid.bundle_aliases');

        self::assertIsArray($aliases);
        self::assertSame('sylius.grid.view_factory', $aliases['Sylius\Grid\View\GridViewFactoryInterface'] ?? null);
        self::assertSame('Sylius\Component\Grid\Data\DataSourceProviderInterface', $aliases['Sylius\Grid\Data\DataSourceProviderInterface'] ?? null);
        self::assertSame([], array_filter(array_keys($aliases), static fn (string $id): bool => !str_starts_with($id, 'Sylius\Grid\\')));
    }

    #[Test]
    public function it_autoconfigures_the_attributes_with_their_legacy_names(): void
    {
        $this->load();

        // Symfony <7.3
        $attributes = method_exists($this->container, 'getAttributeAutoconfigurators')
            ? $this->container->getAttributeAutoconfigurators()
            : $this->container->getAutoconfiguredAttributes();

        foreach ([
            'Annotation\AsGridFieldCallableService',
            'Attribute\AsExpressionFunctionProvider',
            'Attribute\AsExpressionVariables',
            'Attribute\AsField',
            'Attribute\AsFilter',
            'Attribute\AsGrid',
            'Attribute\AsGridMutator',
        ] as $attribute) {
            self::assertArrayHasKey('Sylius\Grid\\' . $attribute, $attributes);
            self::assertArrayHasKey('Sylius\Component\Grid\\' . $attribute, $attributes);
            self::assertSame($attributes['Sylius\Grid\\' . $attribute], $attributes['Sylius\Component\Grid\\' . $attribute]);
        }
    }

    protected function getContainerExtensions(): array
    {
        return [
            new SyliusGridExtension(),
        ];
    }
}
