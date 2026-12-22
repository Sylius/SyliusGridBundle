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

namespace Sylius\Component\Grid\Tests\Unit\Tui;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Sylius\Component\Grid\Provider\GridProviderInterface;
use Sylius\Component\Grid\Tui\FieldRendererInterface;
use Sylius\Component\Grid\Tui\GridCodesProviderInterface;
use Sylius\Component\Grid\Tui\GridPageLoader;
use Sylius\Component\Grid\View\GridView;
use Sylius\Component\Grid\View\GridViewFactoryInterface;

#[CoversClass(GridPageLoader::class)]
final class GridPageLoaderTest extends TestCase
{
    #[Test]
    public function it_gives_the_page_and_the_limit_to_the_data_provider(): void
    {
        $grid = Grid::fromCodeAndDriverConfiguration('app_book', 'doctrine/orm', []);
        $gridProvider = $this->createMock(GridProviderInterface::class);
        $gridProvider->method('get')->willReturn($grid);
        $gridViewFactory = $this->createMock(GridViewFactoryInterface::class);
        $gridViewFactory
            ->expects(self::once())
            ->method('create')
            ->with($grid, new Parameters(['page' => 3, 'limit' => 25, 'sorting' => []]))
            ->willReturn(new GridView([], $grid, new Parameters()))
        ;

        $loader = new GridPageLoader(
            $this->createMock(GridCodesProviderInterface::class),
            $gridProvider,
            $gridViewFactory,
            $this->createMock(FieldRendererInterface::class),
        );

        self::assertNull($loader->load('app_book', 3, 25)->error);
    }
}
