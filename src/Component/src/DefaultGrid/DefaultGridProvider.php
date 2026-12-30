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

namespace Sylius\Grid\DefaultGrid;

use Sylius\Grid\Builder\GridBuilder;
use Sylius\Grid\Configuration\GridConfigurationRemovalsHandler;
use Sylius\Grid\Configuration\GridConfigurationRemovalsHandlerInterface;
use Sylius\Grid\Configuration\GridConfigurationSortingHandler;
use Sylius\Grid\Configuration\GridConfigurationSortingHandlerInterface;
use Sylius\Grid\Definition\ArrayToDefinitionConverterInterface;
use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Exception\UndefinedGridException;
use Sylius\Grid\FieldGuesser\FieldGuesserInterface;
use Sylius\Grid\Mutator\GridMutatorCollection;
use Sylius\Grid\Mutator\GridMutatorCollectionInterface;
use Sylius\Grid\Provider\GridProviderInterface;

/**
 * Last grid provider of the chain: when the requested grid code is a class
 * supported by the field guesser (e.g. a Doctrine entity) and no grid has been
 * registered with this code, it returns a default grid for this class.
 *
 * @experimental
 */
final class DefaultGridProvider implements GridProviderInterface
{
    /**
     * @param array{
     *     actions?: list<string>,
     *     limits?: list<int>,
     *     boolean_template?: string|null,
     *     search_filter?: bool,
     * } $defaultOptions
     */
    public function __construct(
        private readonly ArrayToDefinitionConverterInterface $converter,
        private readonly FieldGuesserInterface $fieldGuesser,
        private readonly DefaultGridBuilderInterface $defaultGridBuilder,
        private readonly array $defaultOptions = [],
        private readonly ?DefaultGridActionsResolverInterface $actionsResolver = null,
        private readonly GridMutatorCollectionInterface $gridMutatorCollection = new GridMutatorCollection(),
        private readonly GridConfigurationRemovalsHandlerInterface $gridConfigurationRemovalsHandler = new GridConfigurationRemovalsHandler(),
        private readonly GridConfigurationSortingHandlerInterface $gridConfigurationSortingHandler = new GridConfigurationSortingHandler(),
    ) {
    }

    public function get(string $code): Grid
    {
        if (!class_exists($code) || !$this->fieldGuesser->supports($code)) {
            throw new UndefinedGridException($code);
        }

        $options = $this->defaultOptions;
        $actions = $this->actionsResolver?->resolve($code);

        if (null !== $actions) {
            $options['actions'] = $actions;
        }

        $gridBuilder = GridBuilder::create($code, $code);

        $this->defaultGridBuilder->build($gridBuilder, $code, $options);

        foreach ($this->gridMutatorCollection->get($code) as $mutator) {
            $mutator($gridBuilder);
        }

        $gridConfiguration = $gridBuilder->toArray();
        $gridConfiguration = $this->gridConfigurationRemovalsHandler->handle($gridConfiguration);
        $gridConfiguration = $this->gridConfigurationSortingHandler->handle($gridConfiguration);

        return $this->converter->convert($code, $gridConfiguration);
    }
}

if (!class_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridProvider::class, false)) {
    class_alias(DefaultGridProvider::class, \Sylius\Component\Grid\DefaultGrid\DefaultGridProvider::class);
}
