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

namespace Sylius\Bundle\GridBundle\Tests\Unit\DefaultGrid;

use App\Entity\Author;
use App\Entity\Book;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridActionsResolverInterface;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridBuilder;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridProvider;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedField;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedFieldType;
use Sylius\Component\Grid\Builder\GridBuilderInterface;
use Sylius\Component\Grid\Definition\ArrayToDefinitionConverter;
use Sylius\Component\Grid\Exception\UndefinedGridException;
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
        $grid = $this->createProvider()->get(Book::class);

        $this->assertSame(Book::class, $grid->getCode());
        $this->assertSame('doctrine/orm', $grid->getDriver());
        $this->assertSame(['class' => Book::class], $grid->getDriverConfiguration());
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
            new ArrayGridProvider($converter, [Book::class => ['driver' => ['name' => 'doctrine/orm', 'options' => ['class' => Book::class]], 'fields' => ['title' => ['type' => 'string']]]]),
            $this->createProvider(),
        ]);

        $grid = $chainProvider->get(Book::class);

        $this->assertSame(['title'], array_keys($grid->getFields()));
        $this->assertSame([], $grid->getFilters());
    }

    #[Test]
    public function it_throws_an_exception_for_an_unsupported_class(): void
    {
        $this->expectException(UndefinedGridException::class);

        $this->createProvider()->get(Author::class);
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
        $grid = $this->createProvider(defaultOptions: ['actions' => ['show'], 'limits' => [5], 'search_filter' => false])->get(Book::class);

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

        $grid = $this->createProvider(defaultOptions: ['actions' => ['create']], actionsResolver: $actionsResolver)->get(Book::class);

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

        $grid = $this->createProvider(defaultOptions: ['actions' => ['create']], actionsResolver: $actionsResolver)->get(Book::class);

        $this->assertSame(['main'], array_keys($grid->getActionGroups()));
    }

    #[Test]
    public function it_applies_the_mutators_registered_for_the_class(): void
    {
        $mutatorCollection = new GridMutatorCollection();
        $mutatorCollection->add(Book::class, new class() implements GridMutatorInterface {
            public function __invoke(GridBuilderInterface $gridBuilder): void
            {
                $gridBuilder
                    ->orderBy('publishedAt', 'desc')
                    ->removeField('title')
                    ->removeAction('delete', 'item')
                ;
            }
        });

        $grid = $this->createProvider(mutatorCollection: $mutatorCollection)->get(Book::class);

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
    ): DefaultGridProvider {
        $fieldGuesser = new InMemoryFieldGuesser([
            Book::class => [
                new GuessedField('title', GuessedFieldType::String),
                new GuessedField('publishedAt', GuessedFieldType::DateTime),
            ],
        ]);

        return new DefaultGridProvider(
            new ArrayToDefinitionConverter(new EventDispatcher()),
            $fieldGuesser,
            new DefaultGridBuilder($fieldGuesser),
            /** @phpstan-ignore argument.type */
            $defaultOptions,
            $actionsResolver,
            $mutatorCollection,
        );
    }
}
