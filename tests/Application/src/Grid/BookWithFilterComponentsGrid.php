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

use App\Entity\Author;
use App\Entity\Book;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\QueryBuilder;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Filter\Filter;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

/**
 * Registered in every environment (see services.yaml), for the filters rendered as live components,
 * whose definitions are resolved from the grid provider.
 */
#[AsGrid(resourceClass: Book::class, name: 'app_book_with_filter_components')]
final class BookWithFilterComponentsGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder
            ->addFilter(
                Filter::create('author', 'entity')
                    ->setFormOptions([
                        'class' => Author::class,
                        // Not serializable: the filter definition must not be part of the live component props
                        'query_builder' => static fn (EntityRepository $repository): QueryBuilder => $repository
                            ->createQueryBuilder('o')
                            ->orderBy('o.name', 'ASC'),
                    ]),
            )
            ->addFilter(
                Filter::create('state', 'select')
                    ->setFormOptions([
                        'choices' => [
                            'published' => 'published',
                            'unpublished' => 'unpublished',
                        ],
                    ]),
            )
            ->addField(
                StringField::create('title')
                    ->setLabel('Title'),
            )
        ;
    }
}
