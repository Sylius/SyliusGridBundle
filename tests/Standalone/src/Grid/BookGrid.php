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

namespace Standalone\Grid;

use Standalone\Entity\Book;
use Sylius\Grid\Attribute\AsGrid;
use Sylius\Grid\Builder\Action\DeleteAction;
use Sylius\Grid\Builder\Field\StringField;
use Sylius\Grid\Builder\Filter\StringFilter;
use Sylius\Grid\Builder\GridBuilderInterface;

#[AsGrid(resourceClass: Book::class, name: 'book')]
final class BookGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->withFilters(StringFilter::create('title'))
            ->withFields(StringField::create('title')->setSortable(true))
            ->withItemActions(DeleteAction::create(['link' => ['route' => 'book_delete', 'parameters' => ['id' => 'resource.id']]]))
        ;
    }
}
