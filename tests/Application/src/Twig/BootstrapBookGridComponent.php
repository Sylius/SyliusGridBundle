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
 * A live grid rendered with the Bootstrap 5 theme, under the live theme.
 */
#[AsLiveComponent(name: 'bootstrap_book_grid', template: 'themed/component/bootstrap_grid.html.twig')]
final class BootstrapBookGridComponent
{
    use ComponentWithGridTrait;
    use DefaultActionTrait;

    protected function getGridName(): string
    {
        return 'app_book';
    }
}
