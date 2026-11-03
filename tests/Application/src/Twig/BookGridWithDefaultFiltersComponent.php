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

namespace App\Twig;

use App\Filter\PublishedFilter;
use Sylius\Component\Grid\Definition\Filter;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The book grid, with a default criterion on the title, a "published" checkbox checked by default
 * and a "publishedAt" exists filter (a select without placeholder) defaulting to false.
 */
#[AsLiveComponent(
    name: 'book_grid_with_default_filters',
    template: 'shared/component/grid.html.twig',
)]
final class BookGridWithDefaultFiltersComponent
{
    use DefaultActionTrait;
    use ComponentWithGridTrait {
        getGridDefinition as private getBaseGridDefinition;
    }

    #[LiveProp]
    public bool $withFilters = false;

    protected function getGridName(): string
    {
        return 'app_book';
    }

    private function getGridDefinition(): Grid
    {
        $grid = $this->getBaseGridDefinition();
        $grid->getFilter('title')->setCriteria(['value' => 'Jurassic']);

        $published = Filter::fromNameAndType('published', PublishedFilter::class);
        $published->setFormOptions(['data' => true]);
        $grid->addFilter($published);

        $publishedAt = Filter::fromNameAndType('publishedAt', 'exists');
        $publishedAt->setCriteria(false);
        $grid->addFilter($publishedAt);

        return $grid;
    }
}
