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

namespace App\Grid;

use App\Entity\Book;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\Action\Action;
use Sylius\Component\Grid\Builder\ActionGroup\BulkActionGroup;
use Sylius\Component\Grid\Builder\ActionGroup\ItemActionGroup;
use Sylius\Component\Grid\Builder\ActionGroup\MainActionGroup;
use Sylius\Component\Grid\Builder\ActionGroup\SubItemActionGroup;
use Sylius\Component\Grid\Builder\Field\StringField;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

/**
 * Registered in every environment (see services.yaml), for the main, bulk and "subitem" actions and the field classes
 * of the themes.
 */
#[AsGrid(resourceClass: Book::class, name: 'app_book_with_subitem_actions')]
final class BookWithSubItemActionsGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->addField(
                StringField::create('title')
                    ->setLabel('Title')
                    ->setSortable(true)
                    ->setOption('vars', ['th_class' => 'header_class_of_the_field', 'td_class' => 'cell_class_of_the_field']),
            )
            ->addField(
                StringField::create('currency')
                    ->setLabel('Currency')
                    ->setPath('price.currencyCode'),
            )
            ->orderBy('title', 'asc')
            ->addActionGroup(
                MainActionGroup::create(
                    Action::create('import', 'link')
                        ->setLabel('Import')
                        ->setOptions(['link' => ['url' => '/books/import']]),
                ),
            )
            ->addActionGroup(
                BulkActionGroup::create(
                    Action::create('export', 'export')
                        ->setLabel('Export')
                        ->setOptions(['link' => ['url' => '/books/export']]),
                ),
            )
            ->addActionGroup(
                ItemActionGroup::create(
                    Action::create('details', 'link')
                        ->setLabel('Details')
                        ->setOptions(['link' => ['url' => '/books/details']]),
                ),
            )
            ->addActionGroup(
                SubItemActionGroup::create(
                    Action::create('duplicate', 'link')
                        ->setLabel('Duplicate')
                        ->setOptions(['link' => ['url' => '/books/duplicate']]),
                    Action::create('archive', 'link')
                        ->setLabel('Archive')
                        ->setOptions(['link' => ['url' => '/books/archive']]),
                ),
            )
            ->setLimits([10, 5])
        ;
    }
}
