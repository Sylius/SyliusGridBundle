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

use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * A live grid rendered with the default template of the bundle, and so with the themes of the grids.
 */
#[AsLiveComponent(name: 'themed_book_grid', template: '@SyliusGrid/component/grid.html.twig')]
final class ThemedBookGridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    protected function getGridName(): string
    {
        return 'app_book';
    }
}
