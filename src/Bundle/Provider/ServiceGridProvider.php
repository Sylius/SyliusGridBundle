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

namespace Sylius\Bundle\GridBundle\Provider;

use Sylius\Bundle\GridBundle\Grid\GridInterface as LegacyGridInterface;
use Sylius\Bundle\GridBundle\Grid\InvokableGrid;
use Sylius\Bundle\GridBundle\Registry\GridRegistryInterface;
use Sylius\Component\Grid\Builder\GridBuilder;
use Sylius\Component\Grid\Configuration\GridConfigurationExtenderInterface;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandlerInterface;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Exception\LogicException;
use Sylius\Component\Grid\Exception\UndefinedGridException;
use Sylius\Component\Grid\GridInterface;
use Sylius\Component\Grid\Mutator\GridMutatorCollection;
use Sylius\Component\Grid\Mutator\GridMutatorCollectionInterface;
use Sylius\Component\Grid\Provider\GridProviderInterface;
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

            if (isset($builderConfiguration['limits'])) {
                /** @phpstan-ignore unset.offset */
                unset($gridConfiguration['limits']);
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
