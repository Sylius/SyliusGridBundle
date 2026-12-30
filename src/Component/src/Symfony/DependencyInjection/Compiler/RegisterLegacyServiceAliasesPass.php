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

namespace Sylius\Grid\Symfony\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Pairs the service ids named after a class of the "Sylius\Grid" namespace with their former "Sylius\Component\Grid"
 * or "Sylius\Bundle\GridBundle" ids:
 * when only one id of a pair exists, the other one becomes an alias to it.
 *
 * - "Sylius\Grid\..." only: the former id becomes a deprecated alias, as autowiring uses the type as written in the code,
 *   which class aliases do not resolve;
 * - the former id only, such as a service registered by an application with the former name:
 *   the new id becomes an alias, so the bundle's references to the new id find it;
 * - both, when the application overrides the former id of one of the bundle's aliases: the bundle's alias
 *   with the new id follows the override, as both names designated the same service before the move.
 *   An alias that the application overrides with the new id is left untouched.
 *
 * The decorations that target an id of a pair are applied to the service, and the bindings of a type to both of its names.
 * It runs twice: early, so that the other passes find the former ids, and late, to see what these passes registered.
 *
 * Will be removed in 2.0, with the aliases of the former names.
 */
final class RegisterLegacyServiceAliasesPass implements CompilerPassInterface
{
    /** @internal */
    public const NAMESPACE = 'Sylius\\Grid\\';

    /** @internal */
    public const BUNDLE_ALIASES_PARAMETER = '.sylius_grid.bundle_aliases';

    private const LEGACY_NAMESPACE = 'Sylius\\Component\\Grid\\';

    /** The service ids named after a class of the bundle, before it moved to the component */
    private const LEGACY_BUNDLE_IDS = [
        'Sylius\\Bundle\\GridBundle\\Doctrine\\DBAL\\Driver' => 'Sylius\\Grid\\Doctrine\\DBAL\\Driver',
        'Sylius\\Bundle\\GridBundle\\Doctrine\\ORM\\Driver' => 'Sylius\\Grid\\Doctrine\\ORM\\Driver',
        'Sylius\\Bundle\\GridBundle\\FieldTypes\\TwigFieldType' => 'Sylius\\Grid\\FieldTypes\\TwigFieldType',
        'Sylius\\Bundle\\GridBundle\\Parser\\ActionOptionsParserInterface' => 'Sylius\\Grid\\Parser\\ActionOptionsParserInterface',
        'Sylius\\Bundle\\GridBundle\\Parser\\OptionsParserInterface' => 'Sylius\\Grid\\Parser\\OptionsParserInterface',
        'Sylius\\Bundle\\GridBundle\\Provider\\ServiceGridProvider' => 'Sylius\\Grid\\Provider\\ServiceGridProvider',
        'Sylius\\Bundle\\GridBundle\\Registry\\GridRegistryInterface' => 'Sylius\\Grid\\Registry\\GridRegistryInterface',
        'Sylius\\Bundle\\GridBundle\\Renderer\\TwigBulkActionGridRenderer' => 'Sylius\\Grid\\Renderer\\TwigBulkActionGridRenderer',
        'Sylius\\Bundle\\GridBundle\\Renderer\\TwigGridRenderer' => 'Sylius\\Grid\\Renderer\\TwigGridRenderer',
        'Sylius\\Bundle\\GridBundle\\Storage\\FilterStorageInterface' => 'Sylius\\Grid\\Storage\\FilterStorageInterface',
        'Sylius\\Bundle\\GridBundle\\Templating\\Helper\\BulkActionGridHelper' => 'Sylius\\Grid\\Templating\\Helper\\BulkActionGridHelper',
        'Sylius\\Bundle\\GridBundle\\Templating\\Helper\\GridHelper' => 'Sylius\\Grid\\Templating\\Helper\\GridHelper',
        'Sylius\\Bundle\\GridBundle\\Twig\\BulkActionGridExtension' => 'Sylius\\Grid\\Twig\\BulkActionGridExtension',
        'Sylius\\Bundle\\GridBundle\\Twig\\GridExtension' => 'Sylius\\Grid\\Twig\\GridExtension',
        'Sylius\\Bundle\\GridBundle\\Command\\StubMakeGrid' => 'Sylius\\Grid\\Symfony\\Command\\StubMakeGrid',
        'Sylius\\Bundle\\GridBundle\\Maker\\MakeGrid' => 'Sylius\\Grid\\Symfony\\Maker\\MakeGrid',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\BooleanFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\BooleanFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\DateFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\DateFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\EntityFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\EntityFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\EnumFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\EnumFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\ExistsFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\ExistsFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\MoneyFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\MoneyFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\NumericRangeFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\NumericRangeFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\SelectFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\SelectFilterType',
        'Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\StringFilterType' => 'Sylius\\Grid\\Symfony\\Form\\Type\\Filter\\StringFilterType',
    ];

    public function process(ContainerBuilder $container): void
    {
        /** @var array<string, string> $bundleAliases */
        $bundleAliases = $container->hasParameter(self::BUNDLE_ALIASES_PARAMETER) ? $container->getParameter(self::BUNDLE_ALIASES_PARAMETER) : [];

        /** @var array<string, bool> $ids */
        $ids = [];
        foreach ($container->getDefinitions() as $id => $definition) {
            $ids[$id] = $definition->isPublic();
        }
        foreach ($container->getAliases() as $id => $alias) {
            $ids[$id] = $alias->isPublic();
        }

        foreach ($ids as $id => $public) {
            $newId = $this->getNewId($id);
            if (null !== $newId) {
                if (!$container->has($newId)) {
                    // The service has been removed since the first run
                    if ($this->isAliasOf($container, $id, $newId)) {
                        $container->removeAlias($id);

                        continue;
                    }

                    $container->setAlias($newId, $this->getAliasTarget($container, $id))->setPublic($public);
                }

                continue;
            }

            $legacyId = $this->getLegacyId($id);
            if (null === $legacyId) {
                continue;
            }

            if ($container->has($legacyId)) {
                if ($this->isOverriddenByTheLegacyId($container, $id, $legacyId, $bundleAliases)) {
                    $container->setAlias($id, $legacyId)->setPublic($public);
                }

                continue;
            }

            // The service has been removed since the first run
            if ($this->isAliasOf($container, $id, $legacyId)) {
                $container->removeAlias($id);

                continue;
            }

            $container
                ->setAlias($legacyId, $this->getAliasTarget($container, $id))
                ->setPublic($public)
                ->setDeprecated('sylius/grid-bundle', '1.17', \sprintf('The "%%alias_id%%" service alias is deprecated, use "%s" instead.', $id))
            ;
        }

        foreach ($container->getDefinitions() as $definition) {
            $this->decorateTheServiceId($container, $definition);
            $this->bindBothTypes($definition);
        }
    }

    /**
     * Decorating an alias only replaces this alias: the services that inject the other id of the pair would not get the decorator.
     */
    private function decorateTheServiceId(ContainerBuilder $container, Definition $definition): void
    {
        /** @var array{0: string, 1: string|null, 2: int, 3?: int}|null $decoratedService */
        $decoratedService = $definition->getDecoratedService();
        if (null === $decoratedService) {
            return;
        }

        $otherId = $this->getNewId($decoratedService[0]) ?? $this->getLegacyId($decoratedService[0]);
        if (null === $otherId || !$this->isAliasOf($container, $decoratedService[0], $otherId)) {
            return;
        }

        $definition->setDecoratedService(
            $otherId,
            $decoratedService[1],
            $decoratedService[2],
            $decoratedService[3] ?? ContainerInterface::EXCEPTION_ON_INVALID_REFERENCE,
        );
    }

    /**
     * The bindings match the types as written in the code, which class aliases do not resolve.
     */
    private function bindBothTypes(Definition $definition): void
    {
        $bindings = $definition->getBindings();
        $otherBindings = [];

        foreach ($bindings as $key => $binding) {
            $parts = explode(' ', $key, 2);
            $otherType = $this->getNewId($parts[0]) ?? $this->getLegacyId($parts[0]);
            if (null === $otherType) {
                continue;
            }

            $parts[0] = $otherType;
            // The same argument is shared, so that using one of the names is enough for the binding to be used
            $otherBindings[implode(' ', $parts)] = $binding;
        }

        if ([] !== $otherBindings) {
            $definition->setBindings($bindings + $otherBindings);
        }
    }

    /**
     * Autowiring an intersection type requires that the aliases of its types for the argument have the same direct target.
     */
    private function getAliasTarget(ContainerBuilder $container, string $id): string
    {
        return str_contains($id, ' ') && $container->hasAlias($id) ? (string) $container->getAlias($id) : $id;
    }

    private function isAliasOf(ContainerBuilder $container, string $id, string $target): bool
    {
        return $container->hasAlias($id) && $target === (string) $container->getAlias($id);
    }

    private function getNewId(string $legacyId): ?string
    {
        if (str_starts_with($legacyId, self::LEGACY_NAMESPACE)) {
            return self::NAMESPACE . substr($legacyId, \strlen(self::LEGACY_NAMESPACE));
        }

        // The id may be followed by the name of an argument, such as "Sylius\Grid\Storage\FilterStorageInterface $adminStorage"
        $parts = explode(' ', $legacyId, 2);
        if (!isset(self::LEGACY_BUNDLE_IDS[$parts[0]])) {
            return null;
        }

        $parts[0] = self::LEGACY_BUNDLE_IDS[$parts[0]];

        return implode(' ', $parts);
    }

    private function getLegacyId(string $id): ?string
    {
        if (!str_starts_with($id, self::NAMESPACE)) {
            return null;
        }

        $parts = explode(' ', $id, 2);
        $legacyBundleId = array_search($parts[0], self::LEGACY_BUNDLE_IDS, true);
        $parts[0] = false !== $legacyBundleId ? $legacyBundleId : self::LEGACY_NAMESPACE . substr($parts[0], \strlen(self::NAMESPACE));

        return implode(' ', $parts);
    }

    /**
     * @param array<string, string> $bundleAliases
     */
    private function isOverriddenByTheLegacyId(ContainerBuilder $container, string $id, string $legacyId, array $bundleAliases): bool
    {
        if (!isset($bundleAliases[$id]) || !$container->hasAlias($id)) {
            return false;
        }

        // The application overrode the new id, or the bundle keeps the service under its legacy id
        $target = (string) $container->getAlias($id);
        if ($target !== $bundleAliases[$id] || $target === $legacyId) {
            return false;
        }

        // The legacy id is an alias to the new one: repointing the new id would make a circular reference
        $seen = [];
        for ($legacyTarget = $legacyId; $container->hasAlias($legacyTarget) && !isset($seen[$legacyTarget]); $legacyTarget = (string) $container->getAlias($legacyTarget)) {
            if ($legacyTarget === $id) {
                return false;
            }
            $seen[$legacyTarget] = true;
        }

        return true;
    }
}
