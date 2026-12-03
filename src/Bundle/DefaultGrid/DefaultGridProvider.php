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

namespace Sylius\Bundle\GridBundle\DefaultGrid;

use Sylius\Bundle\GridBundle\FieldGuesser\FieldGuesserInterface;
use Sylius\Component\Grid\Builder\GridBuilder;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationRemovalsHandlerInterface;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandler;
use Sylius\Component\Grid\Configuration\GridConfigurationSortingHandlerInterface;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Exception\UndefinedGridException;
use Sylius\Component\Grid\Mutator\GridMutatorCollection;
use Sylius\Component\Grid\Mutator\GridMutatorCollectionInterface;
use Sylius\Component\Grid\Provider\GridProviderInterface;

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
