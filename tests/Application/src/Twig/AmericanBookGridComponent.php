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

use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * The book grid, restricted to American authors through an expression in its driver configuration.
 */
#[AsLiveComponent(
    name: 'american_book_grid',
    template: 'shared/component/grid.html.twig',
)]
final class AmericanBookGridComponent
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
        $grid->setDriverConfiguration(array_merge($grid->getDriverConfiguration(), [
            'repository' => [
                'method' => 'createBooksByNationalityQueryBuilder',
                'arguments' => ['@="American"'],
            ],
        ]));

        return $grid;
    }
}
