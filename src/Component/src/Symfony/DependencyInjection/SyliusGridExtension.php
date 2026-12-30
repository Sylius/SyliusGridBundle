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

namespace Sylius\Grid\Symfony\DependencyInjection;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\PHPCRBundle\DoctrinePHPCRBundle;
use Sylius\Bundle\CurrencyBundle\SyliusCurrencyBundle;
use Sylius\Bundle\GridBundle\Doctrine\PHPCRODM\Driver as PHPCRODMDriver;
use Sylius\Bundle\GridBundle\Grid\GridInterface;
use Sylius\Grid\Annotation\AsGridFieldCallableService;
use Sylius\Grid\Attribute\AsExpressionFunctionProvider;
use Sylius\Grid\Attribute\AsExpressionVariables;
use Sylius\Grid\Attribute\AsField;
use Sylius\Grid\Attribute\AsFilter;
use Sylius\Grid\Attribute\AsGrid;
use Sylius\Grid\Attribute\AsGridMutator;
use Sylius\Grid\Data\DataProviderInterface;
use Sylius\Grid\Filtering\ConfigurableFilterInterface;
use Sylius\Grid\Mutator\GridMutatorInterface;
use Sylius\Grid\Symfony\DependencyInjection\Compiler\InvokableGridPass;
use Sylius\Grid\Symfony\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Sylius\Grid\Symfony\SyliusGridBundle;
use Sylius\UiTranslations\Symfony\SyliusUiTranslationsBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Webmozart\Assert\Assert;

final class SyliusGridExtension extends Extension implements PrependExtensionInterface
{
    /**
     * The themes use the translations of "sylius/ui-translations", when installed: they are loaded even when its bundle is not registered.
     */
    public function prepend(ContainerBuilder $container): void
    {
        if (!$container->hasExtension('framework') || !class_exists(SyliusUiTranslationsBundle::class)) {
            return;
        }

        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');
        if (in_array(SyliusUiTranslationsBundle::class, $bundles, true)) {
            return;
        }

        $container->prependExtensionConfig('framework', [
            'translator' => [
                'paths' => [(new SyliusUiTranslationsBundle())->getPath() . '/translations'],
            ],
        ]);
    }

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration($this->getConfiguration([], $container), $configs);
        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../../config'));

        $loader->load('services.php');
        $loader->load('services/default_grid.php');

        /**
         * @var array{
         *     'filter': array<string, string>,
         *     'action': array<string, string>,
         *     'bulk_action': array<string, string>,
         * } $templates
         */
        $templates = $config['templates'];
        /** @var array<string, mixed> $gridsDefinitions */
        $gridsDefinitions = $config['grids'];

        $container->setParameter('sylius.grid.templates.action', $templates['action']);
        $container->setParameter('sylius.grid.templates.bulk_action', $templates['bulk_action']);
        $container->setParameter('sylius.grid.templates.filter', $templates['filter']);
        $container->setParameter('sylius.grids_definitions', $gridsDefinitions);
        $themes = $config['themes'];
        Assert::isList($themes);
        Assert::allString($themes);
        $container->setParameter('sylius_grid.themes', $themes);

        /** @var array<string, mixed> $defaultGrid */
        $defaultGrid = $config['default_grid'];

        $container->setParameter('sylius_grid.default_grid', $defaultGrid);

        $container->setAlias('sylius.grid.renderer', 'sylius.grid.renderer.twig');
        $container->setAlias('sylius.grid.bulk_action_renderer', 'sylius.grid.bulk_action_renderer.twig');
        $container->setAlias('sylius.grid.data_extractor', 'sylius.grid.data_extractor.property_access');

        $container->setAlias('sylius_grid.renderer', 'sylius.grid.renderer');
        $container->setAlias('sylius_grid.bulk_action_renderer', 'sylius.grid.bulk_action_renderer');
        $container->setAlias('sylius_grid.data_extractor', 'sylius.grid.data_extractor');

        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');

        if (isset($bundles['TwigBundle'])) {
            $loader->load('services/integrations/twig.php');
        }

        if (\class_exists(SyliusCurrencyBundle::class)) {
            $loader->load('services/integrations/sylius_currency_bundle.php');
        }

        if (\class_exists(DoctrineBundle::class)) {
            $loader->load('services/integrations/doctrine/orm.php');
        }

        // The deprecated driver is not part of the "sylius/grid" package
        if (\class_exists(DoctrinePHPCRBundle::class) && \class_exists(PHPCRODMDriver::class)) {
            @trigger_error(sprintf(
                'The "%s" driver is deprecated in Sylius 1.3. Doctrine PHPCR will no longer be supported in Sylius 2.0.',
                SyliusGridBundle::DRIVER_DOCTRINE_PHPCR_ODM,
            ), \E_USER_DEPRECATED);
            $loader->load('services/integrations/doctrine/phpcr-odm.php');
        }

        $this->registerBundleServiceAliases($container);

        $container->registerForAutoconfiguration(GridInterface::class)
            ->addTag('sylius.grid')
        ;

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsFilter::class,
            static function (ChildDefinition $definition, AsFilter $attribute, \ReflectionClass $reflector): void {
                $definition->addTag(AsFilter::SERVICE_TAG, [
                    'type' => $attribute->type ?? $reflector->getName(),
                    'form_type' => $attribute->formType,
                    'template' => $attribute->template,
                ]);
            },
        );

        $this->registerAttributeForAutoconfiguration($container, AsGrid::class, InvokableGridPass::autoconfigureFromAttribute(...));

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsField::class,
            static function (ChildDefinition $definition, AsField $attribute, \ReflectionClass $reflector): void {
                $definition->addTag(AsField::SERVICE_TAG, [
                    'type' => $attribute->type ?? $reflector->getName(),
                ]);
            },
        );

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsGridMutator::class,
            static function (ChildDefinition $definition, AsGridMutator $attribute, \ReflectionClass $reflector): void {
                if (!is_a($reflector->name, GridMutatorInterface::class, true)) {
                    throw new RuntimeException(\sprintf('Grid mutator "%s" should implement %s', $reflector->name, GridMutatorInterface::class));
                }

                $definition->addTag('sylius.grid_mutator', [
                    'grid' => $attribute->grid,
                    'priority' => $attribute->priority,
                ]);
            },
        );

        $container->registerForAutoconfiguration(ConfigurableFilterInterface::class)
            ->addTag(AsFilter::SERVICE_TAG)
        ;

        $container->registerForAutoconfiguration(DataProviderInterface::class)
            ->addTag('sylius.grid_data_provider')
        ;

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsExpressionFunctionProvider::class,
            static function (ChildDefinition $definition, AsExpressionFunctionProvider $attribute, \Reflector $reflector): void {
                $definition->addTag(AsExpressionFunctionProvider::SERVICE_TAG);
            },
        );

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsExpressionVariables::class,
            static function (ChildDefinition $definition, AsExpressionVariables $attribute, \Reflector $reflector): void {
                $definition->addTag(AsExpressionVariables::SERVICE_TAG);
            },
        );

        $this->registerAttributeForAutoconfiguration(
            $container,
            AsGridFieldCallableService::class,
            static function (ChildDefinition $definition, AsGridFieldCallableService $attribute, \Reflector $reflector): void {
                $definition->addTag('sylius.grid_field_callable_service');
            },
        );
    }

    /**
     * Keeps the targets of the bundle's aliases named after a class of the "Sylius\Grid" namespace,
     * so that RegisterLegacyServiceAliasesPass can tell them from the aliases overridden by the application.
     * Will be removed in 2.0, with the "Sylius\Component\Grid" aliases.
     */
    private function registerBundleServiceAliases(ContainerBuilder $container): void
    {
        $aliases = [];
        foreach ($container->getAliases() as $id => $alias) {
            if (str_starts_with($id, RegisterLegacyServiceAliasesPass::NAMESPACE)) {
                $aliases[$id] = (string) $alias;
            }
        }

        $container->setParameter(RegisterLegacyServiceAliasesPass::BUNDLE_ALIASES_PARAMETER, $aliases);
    }

    /**
     * Registers the configurator for the attribute, and for its legacy name in the "Sylius\Component\Grid" namespace:
     * Symfony matches the attributes by the name written in the code, which class aliases do not resolve.
     * The legacy names will be removed in 2.0.
     *
     * @param class-string $attributeClass
     */
    private function registerAttributeForAutoconfiguration(ContainerBuilder $container, string $attributeClass, callable $configurator): void
    {
        $container->registerAttributeForAutoconfiguration($attributeClass, $configurator);

        if (str_starts_with($attributeClass, 'Sylius\\Grid\\')) {
            /** @var class-string $legacyAttributeClass */
            $legacyAttributeClass = 'Sylius\\Component\\Grid\\' . substr($attributeClass, \strlen('Sylius\\Grid\\'));
            $container->registerAttributeForAutoconfiguration($legacyAttributeClass, $configurator);
        }
    }

    /**
     * @param array<int, mixed> $config
     */
    public function getConfiguration(array $config, ContainerBuilder $container): Configuration
    {
        $configuration = new Configuration();

        $container->addObjectResource($configuration);

        return $configuration;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\DependencyInjection\SyliusGridExtension::class, false)) {
    class_alias(SyliusGridExtension::class, \Sylius\Bundle\GridBundle\DependencyInjection\SyliusGridExtension::class);
}
