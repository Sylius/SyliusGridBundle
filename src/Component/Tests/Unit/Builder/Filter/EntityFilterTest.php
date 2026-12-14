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

namespace Sylius\Component\Grid\Tests\Unit\Builder\Filter;

use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Builder\Filter\EntityFilter;
use Sylius\Component\Grid\Builder\Filter\FilterInterface;
use Sylius\Component\Grid\Tests\Dummy\Foo;

final class EntityFilterTest extends TestCase
{
    public function testCreatesEntityFilters(): void
    {
        $filter = EntityFilter::create('author', Foo::class);

        $this->assertInstanceOf(FilterInterface::class, $filter);
        $this->assertEquals([
            'type' => 'entity',
            'form_options' => [
                'class' => Foo::class,
            ],
        ], $filter->toArray());
    }

    public function testCreatesEntityFiltersWithMultipleOption(): void
    {
        $filter = EntityFilter::create('author', Foo::class, true);

        $this->assertInstanceOf(FilterInterface::class, $filter);
        $this->assertEquals([
            'type' => 'entity',
            'form_options' => [
                'class' => Foo::class,
                'multiple' => true,
            ],
        ], $filter->toArray());
    }
}
