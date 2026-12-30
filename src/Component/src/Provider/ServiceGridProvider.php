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

namespace Sylius\Grid\Provider;

use Sylius\Bundle\GridBundle\Grid\GridInterface as LegacyGridInterface;
use Sylius\Grid\Builder\GridBuilder;
use Sylius\Grid\Configuration\GridConfigurationExtenderInterface;
use Sylius\Grid\Configuration\GridConfigurationRemovalsHandler;
use Sylius\Grid\Configuration\GridConfigurationRemovalsHandlerInterface;
use Sylius\Grid\Configuration\GridConfigurationSortingHandler;
use Sylius\Grid\Configuration\GridConfigurationSortingHandlerInterface;
use Sylius\Grid\Definition\ArrayToDefinitionConverterInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Exception\LogicException;
use Sylius\Grid\Exception\UndefinedGridException;
use Sylius\Grid\GridInterface;
use Sylius\Grid\InvokableGrid;
use Sylius\Grid\Mutator\GridMutatorCollection;
use Sylius\Grid\Mutator\GridMutatorCollectionInterface;
use Sylius\Grid\Registry\GridRegistryInterface;
use Webmozart\Assert\Assert;

final class ServiceGridProvider implements GridProviderInterface
{
    private ArrayToDefinitionConverterInterface $converter;

    private GridRegistryInterface $gridRegistry;

    private GridConfigurationExtenderInterface $gridConfigurationExtender;

    private GridConfigurationRemovalsHandlerInterface $gridConfigurationRemovalsHandler;

    private GridConfigurationSortingHandlerInterface $gridConfigurationSortingHandler;

    private GridMutatorCollectionInterface $gridMutatorCollection;

    public function __construct(
        ArrayToDefinitionConverterInterface $converter,
        GridRegistryInterface $gridRegistry,
        GridConfigurationExtenderInterface $gridConfigurationExtender,
        ?GridConfigurationRemovalsHandlerInterface $gridConfigurationRemovalsHandler = null,
        ?GridConfigurationSortingHandlerInterface $gridConfigurationSortingHandler = null,
        ?GridMutatorCollectionInterface $gridMutatorCollection = null,
    ) {
        $this->converter = $converter;
        $this->gridRegistry = $gridRegistry;
        $this->gridConfigurationExtender = $gridConfigurationExtender;
        $this->gridConfigurationRemovalsHandler = $gridConfigurationRemovalsHandler ?? new GridConfigurationRemovalsHandler();
        $this->gridConfigurationSortingHandler = $gridConfigurationSortingHandler ?? new GridConfigurationSortingHandler();
        $this->gridMutatorCollection = $gridMutatorCollection ?? new GridMutatorCollection();
    }

    public function get(string $code): Grid
    {
        if (is_a($code, LegacyGridInterface::class, true)) {
            $code = $code::getName();
        }

        $grid = $this->gridRegistry->getGrid($code);

        if (null === $grid) {
            throw new UndefinedGridException($code);
        }

        $gridConfiguration = $this->getGridConfiguration($grid);

        if (isset($gridConfiguration['extends'])) {
            /** @var string $parentGridCode */
            $parentGridCode = $gridConfiguration['extends'];
            $gridConfiguration = $this->extend($gridConfiguration, $parentGridCode);
        }

        $gridConfiguration = $this->gridConfigurationRemovalsHandler->handle($gridConfiguration);
        $gridConfiguration = $this->gridConfigurationSortingHandler->handle($gridConfiguration);

        return $this->converter->convert($code, $gridConfiguration);
    }

    /**
     * @param array<string, mixed> $gridConfiguration
     *
     * @return array<string, mixed>
     */
    private function extend(array $gridConfiguration, string $parentGridCode): array
    {
        $parentGrid = $this->gridRegistry->getGrid($parentGridCode);

        Assert::notNull($parentGrid, sprintf('Parent grid with code "%s" does not exists.', $parentGridCode));

        $parentGridConfiguration = $this->getGridConfiguration($parentGrid);

        return $this->gridConfigurationExtender->extends($gridConfiguration, $parentGridConfiguration);
    }

    /**
     * @return array<string, mixed>
     */
    private function getGridConfiguration(LegacyGridInterface|GridInterface $grid): array
    {
        if ($grid instanceof LegacyGridInterface) {
            /** @var array{
             *      driver: array{
             *          name: string,
             *          options: array<string, mixed>
             *      },
             *  } $gridConfiguration */
            $gridConfiguration = $grid->toArray();

            $driver = $gridConfiguration['driver']['name'] ?? null;
            $driverOptions = $gridConfiguration['driver']['options'] ?? [];

            $gridBuilder = GridBuilder::create($grid->getName());

            if (null !== $driver) {
                $gridBuilder->setDriver($driver);
            }

            foreach ($driverOptions as $option => $value) {
                $gridBuilder->setDriverOption($option, $value);
            }

            foreach ($this->gridMutatorCollection->get($grid->getName()) as $mutator) {
                ($mutator)($gridBuilder);
            }

            /** @var array<string, mixed> $builderConfiguration */
            $builderConfiguration = $gridBuilder->toArray();

            /** @var array<string, mixed> $builderRemovals */
            $builderRemovals = $builderConfiguration['removals'] ?? [];

            if ([] !== $builderRemovals) {
                $builderConfiguration['removals'] = $this->mergeRemovals(
                    $gridConfiguration['removals'] ?? [],
                    $builderRemovals,
                );
            }

            if (isset($builderConfiguration['sorting'])) {
                /** @phpstan-ignore unset.offset */
                unset($gridConfiguration['sorting']);
            }

            /** @var array<string, mixed> $newGridConfiguration */
            $newGridConfiguration = array_replace_recursive($gridConfiguration, $builderConfiguration);

            return $newGridConfiguration;
        }

        if (!$grid instanceof InvokableGrid) {
            throw new LogicException(sprintf('"%s" should be an instance of "%s"', $grid::class, InvokableGrid::class));
        }

        $gridBuilder = GridBuilder::create($grid->getName(), $grid->getResourceClass());

        if (null !== $grid->getProvider()) {
            $gridBuilder->setProvider($grid->getProvider());
        }

        $grid($gridBuilder);

        foreach ($this->gridMutatorCollection->get($grid->getName()) as $mutator) {
            ($mutator)($gridBuilder);
        }

        return $gridBuilder->toArray();
    }

    /**
     * Removals contain numeric lists (flat for fields/filters, nested per group for actions) —
     * array_replace_recursive would collide their indexes, so union them instead.
     *
     * @param array<array-key, mixed> $existing
     * @param array<array-key, mixed> $new
     *
     * @return array<array-key, mixed>
     */
    private function mergeRemovals(array $existing, array $new): array
    {
        foreach ($new as $key => $value) {
            if (is_int($key)) {
                if (!in_array($value, $existing, true)) {
                    $existing[] = $value;
                }
            } elseif (is_array($value)) {
                /** @var array<array-key, mixed> $subExisting */
                $subExisting = $existing[$key] ?? [];
                /** @var array<array-key, mixed> $subValue */
                $subValue = $value;
                $existing[$key] = $this->mergeRemovals($subExisting, $subValue);
            } else {
                $existing[$key] = $value;
            }
        }

        return $existing;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Provider\ServiceGridProvider::class, false)) {
    class_alias(ServiceGridProvider::class, \Sylius\Bundle\GridBundle\Provider\ServiceGridProvider::class);
}
