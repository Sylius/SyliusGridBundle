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

use Sylius\Bundle\GridBundle\Doctrine\ORM\Driver as DoctrineORMDriver;
use Sylius\Bundle\GridBundle\SyliusGridBundle;
use Sylius\Component\Grid\DefaultGrid\DefaultGridBuilder;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    /**
     * @return TreeBuilder<'array'>
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('sylius_grid');

        /** @var ArrayNodeDefinition<TreeBuilder<'array'>> $rootNode */
        $rootNode = $treeBuilder->getRootNode();

        $this->addDriversSection($rootNode);
        $this->addTemplatesSection($rootNode);
        $this->addDefaultsSection($rootNode);
        $this->addThemesSection($rootNode);
        $this->addGridsSection($rootNode);
        $this->addDefaultGridSection($rootNode);

        return $treeBuilder;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addDriversSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('drivers')
                    ->setDeprecated('sylius/grid-bundle', '1.15', 'Drivers config is deprecated and will be removed in 2.0, register drivers using tagged service "sylius.grid_driver" instead.')
                    ->defaultValue([])
                    ->enumPrototype()->values(SyliusGridBundle::getAvailableDrivers())->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addThemesSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('themes')
                    ->info('The Twig themes of the grids, after the default one ("@SyliusGrid/themes/default.html.twig"). The last theme defining a block renders it. Experimental.')
                    ->example(['grid/theme.html.twig'])
                    ->defaultValue([])
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addTemplatesSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('templates')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('filter')
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('action')
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('bulk_action')
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addDefaultGridSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('default_grid')
                    ->info('Grid built from the Doctrine mapping when a Doctrine entity class is used as the grid code and no grid has been registered with this code.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('actions')
                            ->info('Actions of the default grid, when no actions resolver gives them (e.g. from the resource operations).')
                            ->performNoDeepMerging()
                            ->enumPrototype()->values(DefaultGridBuilder::ACTIONS)->end()
                            ->defaultValue([
                                DefaultGridBuilder::ACTION_CREATE,
                                DefaultGridBuilder::ACTION_UPDATE,
                                DefaultGridBuilder::ACTION_DELETE,
                                DefaultGridBuilder::ACTION_BULK_DELETE,
                            ])
                        ->end()
                        ->arrayNode('limits')
                            ->info('Pagination limits of the default grid; when empty, the "defaults.limits" are used.')
                            ->performNoDeepMerging()
                            ->integerPrototype()->end()
                        ->end()
                        ->scalarNode('boolean_template')
                            ->info('Twig template rendering boolean fields; they are rendered as strings when null.')
                            ->defaultNull()
                        ->end()
                        ->booleanNode('search_filter')
                            ->info('Whether to add a "search" filter on the string fields.')
                            ->defaultTrue()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addGridsSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('grids')
                    ->useAttributeAsKey('code')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('extends')->cannotBeEmpty()->end()
                            ->scalarNode('provider')->cannotBeEmpty()->end()
                            ->arrayNode('driver')
                                ->addDefaultsIfNotSet()
                                ->children()
                                    ->scalarNode('name')->cannotBeEmpty()->defaultValue(DoctrineORMDriver::NAME)->end()
                                    ->arrayNode('options')
                                        ->performNoDeepMerging()
                                        ->variablePrototype()->end()
                                        ->defaultValue([])
                                    ->end()
                                ->end()
                            ->end()
                            ->arrayNode('sorting')
                                ->performNoDeepMerging()
                                ->useAttributeAsKey('name')
                                ->enumPrototype()->values(['asc', 'desc'])->cannotBeEmpty()->end()
                            ->end()
                            ->arrayNode('limits')
                                ->info('Pagination limits of the grid; when empty, the limits of the extended grid or the "defaults.limits" are used.')
                                ->performNoDeepMerging()
                                ->integerPrototype()->end()
                            ->end()
                            ->arrayNode('fields')
                                ->useAttributeAsKey('name')
                                ->arrayPrototype()
                                    ->children()
                                        ->scalarNode('type')->isRequired()->cannotBeEmpty()->end()
                                        ->scalarNode('label')->cannotBeEmpty()->end()
                                        ->scalarNode('path')->cannotBeEmpty()->end()
                                        ->scalarNode('sortable')->end()
                                        ->scalarNode('enabled')->defaultTrue()->end()
                                        ->scalarNode('position')->defaultValue(100)->end()
                                        ->arrayNode('options')
                                            ->performNoDeepMerging()
                                            ->variablePrototype()->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                            ->arrayNode('filters')
                                ->useAttributeAsKey('name')
                                ->arrayPrototype()
                                    ->children()
                                        ->scalarNode('type')->isRequired()->cannotBeEmpty()->end()
                                        ->scalarNode('label')->cannotBeEmpty()->end()
                                        ->scalarNode('enabled')->defaultTrue()->end()
                                        ->scalarNode('template')->end()
                                        ->scalarNode('position')->defaultValue(100)->end()
                                        ->arrayNode('options')
                                            ->performNoDeepMerging()
                                            ->variablePrototype()->end()
                                        ->end()
                                        ->arrayNode('form_options')
                                            ->performNoDeepMerging()
                                            ->variablePrototype()->end()
                                        ->end()
                                        ->variableNode('default_value')->end()
                                    ->end()
                                ->end()
                            ->end()
                            ->arrayNode('actions')
                                ->useAttributeAsKey('name')
                                ->arrayPrototype()
                                    ->useAttributeAsKey('name')
                                    ->arrayPrototype()
                                        ->children()
                                            ->scalarNode('type')->isRequired()->end()
                                            ->scalarNode('label')->end()
                                            ->scalarNode('enabled')->defaultTrue()->end()
                                            ->scalarNode('template')->end()
                                            ->scalarNode('icon')->end()
                                            ->scalarNode('position')->defaultValue(100)->end()
                                            ->arrayNode('options')
                                                ->performNoDeepMerging()
                                                ->variablePrototype()->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                            ->arrayNode('removals')
                                ->ignoreExtraKeys(false)
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param ArrayNodeDefinition<TreeBuilder<'array'>> $node
     */
    private function addDefaultsSection(ArrayNodeDefinition $node): void
    {
        $node
            ->children()
                ->arrayNode('defaults')
                    ->info('Defaults applied to every grid that does not define its own values.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('limits')
                            ->info('Pagination limits used by grids which do not define any limits. The first one is the default number of items per page.')
                            ->performNoDeepMerging()
                            ->integerPrototype()->min(1)->end()
                            ->defaultValue([10, 25, 50])
                        ->end()
                    ->end()
            ->end()
        ;
    }
}
