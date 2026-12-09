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

namespace Sylius\Bundle\GridBundle\Tests\Integration\DefaultGrid;

use App\Entity\Author;
use App\Entity\Book;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridProvider;
use Sylius\Component\Grid\Exception\UndefinedGridException;
use Sylius\Component\Grid\Provider\ChainProvider;
use Sylius\Component\Grid\Provider\GridProviderInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(DefaultGridProvider::class)]
final class DefaultGridProviderTest extends KernelTestCase
{
    private GridProviderInterface $gridProvider;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var GridProviderInterface $gridProvider */
        $gridProvider = self::getContainer()->get('sylius.grid.provider');
        $this->gridProvider = $gridProvider;
    }

    #[Test]
    public function it_provides_a_default_grid_for_a_doctrine_entity_through_the_chain_provider(): void
    {
        $grid = $this->gridProvider->get(Book::class);

        $this->assertSame(Book::class, $grid->getCode());
        $this->assertSame(['class' => Book::class], $grid->getDriverConfiguration());
        // "publishedAt" is mapped but has no getter, "price" is an embeddable
        $this->assertSame(['title', 'state', 'enabled', 'createdAt', 'updatedAt', 'author'], array_keys($grid->getFields()));
        $this->assertSame(['search'], array_keys($grid->getFilters()));
        $this->assertSame(['main', 'item', 'bulk'], array_keys($grid->getActionGroups()));
    }

    #[Test]
    public function it_applies_the_mutators_registered_for_the_entity_class(): void
    {
        $this->assertSame(['name' => 'asc'], $this->gridProvider->get(Author::class)->getSorting());
    }

    #[Test]
    public function it_is_the_last_provider_of_the_chain(): void
    {
        /** @var iterable<object> $providers */
        $providers = (new \ReflectionProperty(ChainProvider::class, 'providers'))->getValue(self::getContainer()->get('sylius.grid.chain_provider'));
        $providers = iterator_to_array($providers, false);

        $this->assertInstanceOf(DefaultGridProvider::class, end($providers));
    }

    #[Test]
    public function it_still_throws_an_exception_for_an_unknown_grid(): void
    {
        $this->expectException(UndefinedGridException::class);

        $this->gridProvider->get(self::class);
    }
}
