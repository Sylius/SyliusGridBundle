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

namespace Sylius\Component\Grid\Tests\Unit\DefaultGrid;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Builder\GridBuilderInterface;
use Sylius\Component\Grid\DefaultGrid\DefaultGridActionsResolverInterface;
use Sylius\Component\Grid\DefaultGrid\DefaultGridBuilder;
use Sylius\Component\Grid\DefaultGrid\DefaultGridProvider;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverter;
use Sylius\Component\Grid\Exception\UndefinedGridException;
use Sylius\Component\Grid\FieldGuesser\GuessedField;
use Sylius\Component\Grid\FieldGuesser\GuessedFieldType;
use Sylius\Component\Grid\Mutator\GridMutatorCollection;
use Sylius\Component\Grid\Mutator\GridMutatorInterface;
use Sylius\Component\Grid\Provider\ArrayGridProvider;
use Sylius\Component\Grid\Provider\ChainProvider;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class DefaultGridProviderTest extends TestCase
{
    #[Test]
    public function it_provides_a_default_grid_for_a_supported_class(): void
    {
        $grid = $this->createProvider()->get(Movie::class);

        $this->assertSame(Movie::class, $grid->getCode());
        $this->assertSame('doctrine/orm', $grid->getDriver());
        $this->assertSame(['class' => Movie::class], $grid->getDriverConfiguration());
        $this->assertSame(['title', 'publishedAt'], array_keys($grid->getFields()));
        $this->assertSame(['search'], array_keys($grid->getFilters()));
        $this->assertSame(['update', 'delete'], array_keys($grid->getActionGroup('item')->getActions()));
        $this->assertSame([10, 25, 50], $grid->getLimits());
    }

    #[Test]
    public function it_lets_an_explicit_grid_registered_with_the_class_name_win_in_a_chain(): void
    {
        $converter = new ArrayToDefinitionConverter(new EventDispatcher());
        $chainProvider = new ChainProvider([
            new ArrayGridProvider($converter, [Movie::class => ['driver' => ['name' => 'doctrine/orm', 'options' => ['class' => Movie::class]], 'fields' => ['title' => ['type' => 'string']]]]),
            $this->createProvider(),
        ]);

        $grid = $chainProvider->get(Movie::class);

        $this->assertSame(['title'], array_keys($grid->getFields()));
        $this->assertSame([], $grid->getFilters());
    }

    #[Test]
    public function it_throws_an_exception_for_an_unsupported_class(): void
    {
        $this->expectException(UndefinedGridException::class);

        $this->createProvider()->get(\stdClass::class);
    }

    #[Test]
    public function it_throws_an_exception_for_a_code_that_is_not_a_class(): void
    {
        $this->expectException(UndefinedGridException::class);

        $this->createProvider()->get('app_book');
    }

    #[Test]
    public function it_uses_the_default_options(): void
    {
        $grid = $this->createProvider(defaultOptions: ['actions' => ['show'], 'limits' => [5], 'search_filter' => false])->get(Movie::class);

        $this->assertSame(['item'], array_keys($grid->getActionGroups()));
        $this->assertSame(['show'], array_keys($grid->getActionGroup('item')->getActions()));
        $this->assertSame([5], $grid->getLimits());
        $this->assertSame([], $grid->getFilters());
    }

    #[Test]
    public function it_uses_the_actions_given_by_the_actions_resolver(): void
    {
        $actionsResolver = new class() implements DefaultGridActionsResolverInterface {
            public function resolve(string $resourceClass): ?array
            {
                return [DefaultGridBuilder::ACTION_SHOW, DefaultGridBuilder::ACTION_UPDATE];
            }
        };

        $grid = $this->createProvider(defaultOptions: ['actions' => ['create']], actionsResolver: $actionsResolver)->get(Movie::class);

        $this->assertSame(['item'], array_keys($grid->getActionGroups()));
        $this->assertSame(['show', 'update'], array_keys($grid->getActionGroup('item')->getActions()));
    }

    #[Test]
    public function it_falls_back_on_the_default_options_when_the_actions_resolver_returns_null(): void
    {
        $actionsResolver = new class() implements DefaultGridActionsResolverInterface {
            public function resolve(string $resourceClass): ?array
            {
                return null;
            }
        };

        $grid = $this->createProvider(defaultOptions: ['actions' => ['create']], actionsResolver: $actionsResolver)->get(Movie::class);

        $this->assertSame(['main'], array_keys($grid->getActionGroups()));
    }

    #[Test]
    public function it_applies_the_mutators_registered_for_the_class(): void
    {
        $mutatorCollection = new GridMutatorCollection();
        $mutatorCollection->add(Movie::class, new class() implements GridMutatorInterface {
            public function __invoke(GridBuilderInterface $gridBuilder): void
            {
                $gridBuilder
                    ->orderBy('publishedAt', 'desc')
                    ->removeField('title')
                    ->removeAction('delete', 'item')
                ;
            }
        });

        $grid = $this->createProvider(mutatorCollection: $mutatorCollection)->get(Movie::class);

        $this->assertSame(['publishedAt'], array_keys($grid->getFields()));
        $this->assertSame(['publishedAt' => 'desc'], $grid->getSorting());
        $this->assertSame(['update'], array_keys($grid->getActionGroup('item')->getActions()));
    }

    /**
     * @param array<string, mixed> $defaultOptions
     */
    private function createProvider(
        array $defaultOptions = [],
        ?DefaultGridActionsResolverInterface $actionsResolver = null,
        GridMutatorCollection $mutatorCollection = new GridMutatorCollection(),
        array $defaultLimits = [10, 25, 50],
    ): DefaultGridProvider {
        $fieldGuesser = new InMemoryFieldGuesser([
            Movie::class => [
                new GuessedField('title', GuessedFieldType::String),
                new GuessedField('publishedAt', GuessedFieldType::DateTime),
            ],
        ]);

        return new DefaultGridProvider(
            new ArrayToDefinitionConverter(new EventDispatcher(), $defaultLimits),
            $fieldGuesser,
            new DefaultGridBuilder($fieldGuesser),
            /** @phpstan-ignore argument.type */
            $defaultOptions,
            $actionsResolver,
            $mutatorCollection,
        );
    }

    #[Test]
    public function it_uses_the_global_default_limits_when_the_default_grid_has_no_limits(): void
    {
        $grid = $this->createProvider(defaultLimits: [20, 50])->get(Movie::class);

        $this->assertSame([20, 50], $grid->getLimits());
    }
}
