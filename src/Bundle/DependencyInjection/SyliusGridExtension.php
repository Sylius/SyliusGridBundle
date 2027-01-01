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

namespace Sylius\Bundle\GridBundle\DependencyInjection;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\PHPCRBundle\DoctrinePHPCRBundle;
use Sylius\Bundle\CurrencyBundle\SyliusCurrencyBundle;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\InvokableGridPass;
use Sylius\Bundle\GridBundle\Grid\GridInterface;
use Sylius\Bundle\GridBundle\SyliusGridBundle;
use Sylius\Component\Grid\Annotation\AsGridFieldCallableService;
use Sylius\Component\Grid\Attribute\AsExpressionFunctionProvider;
use Sylius\Component\Grid\Attribute\AsExpressionVariables;
use Sylius\Component\Grid\Attribute\AsField;
use Sylius\Component\Grid\Attribute\AsFilter;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Attribute\AsGridMutator;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Filtering\ConfigurableFilterInterface;
use Sylius\Component\Grid\Mutator\GridMutatorInterface;
use Sylius\UiTranslations\Symfony\SyliusUiTranslationsBundle;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Twig\Environment;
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
        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));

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

        /** @var array{limits: list<int>} $defaults */
        $defaults = $config['defaults'];

        $container->setParameter('sylius_grid.defaults.limits', $defaults['limits']);

        $container->setAlias('sylius.grid.renderer', 'sylius.grid.renderer.twig');
        $container->setAlias('sylius.grid.bulk_action_renderer', 'sylius.grid.bulk_action_renderer.twig');
        $container->setAlias('sylius.grid.data_extractor', 'sylius.grid.data_extractor.property_access');

        $container->setAlias('sylius_grid.renderer', 'sylius.grid.renderer');
        $container->setAlias('sylius_grid.bulk_action_renderer', 'sylius.grid.bulk_action_renderer');
        $container->setAlias('sylius_grid.data_extractor', 'sylius.grid.data_extractor');

        if ($container::willBeAvailable('twig/twig', Environment::class, ['symfony/twig-bundle'])) {
            $loader->load('services/integrations/twig.php');
        }

        if (\class_exists(SyliusCurrencyBundle::class)) {
            $loader->load('services/integrations/sylius_currency_bundle.php');
        }

        if (\class_exists(DoctrineBundle::class)) {
            $loader->load('services/integrations/doctrine/orm.php');
        }

        if (\class_exists(DoctrinePHPCRBundle::class)) {
            @trigger_error(sprintf(
                'The "%s" driver is deprecated in Sylius 1.3. Doctrine PHPCR will no longer be supported in Sylius 2.0.',
                SyliusGridBundle::DRIVER_DOCTRINE_PHPCR_ODM,
            ), \E_USER_DEPRECATED);
            $loader->load('services/integrations/doctrine/phpcr-odm.php');
        }

        $container->registerForAutoconfiguration(GridInterface::class)
            ->addTag('sylius.grid')
        ;

        $container->registerAttributeForAutoconfiguration(
            AsFilter::class,
            static function (ChildDefinition $definition, AsFilter $attribute, \ReflectionClass $reflector): void {
                $definition->addTag(AsFilter::SERVICE_TAG, [
                    'type' => $attribute->type ?? $reflector->getName(),
                    'form_type' => $attribute->formType,
                    'template' => $attribute->template,
                ]);
            },
        );

        $container->registerAttributeForAutoconfiguration(AsGrid::class, InvokableGridPass::autoconfigureFromAttribute(...));

        $container->registerAttributeForAutoconfiguration(
            AsField::class,
            static function (ChildDefinition $definition, AsField $attribute, \ReflectionClass $reflector): void {
                $definition->addTag(AsField::SERVICE_TAG, [
                    'type' => $attribute->type ?? $reflector->getName(),
                ]);
            },
        );

        $container->registerAttributeForAutoconfiguration(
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

        $container->registerAttributeForAutoconfiguration(
            AsExpressionFunctionProvider::class,
            static function (ChildDefinition $definition, AsExpressionFunctionProvider $attribute, \Reflector $reflector): void {
                $definition->addTag(AsExpressionFunctionProvider::SERVICE_TAG);
            },
        );

        $container->registerAttributeForAutoconfiguration(
            AsExpressionVariables::class,
            static function (ChildDefinition $definition, AsExpressionVariables $attribute, \Reflector $reflector): void {
                $definition->addTag(AsExpressionVariables::SERVICE_TAG);
            },
        );

        $container->registerAttributeForAutoconfiguration(
            AsGridFieldCallableService::class,
            static function (ChildDefinition $definition, AsGridFieldCallableService $attribute, \Reflector $reflector): void {
                $definition->addTag('sylius.grid_field_callable_service');
            },
        );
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
