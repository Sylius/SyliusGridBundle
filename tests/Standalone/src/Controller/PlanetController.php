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

namespace Standalone\Controller;

use Sylius\Grid\Parameters;
use Sylius\Grid\Provider\GridProviderInterface;
use Sylius\Grid\View\GridViewFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

final class PlanetController
{
    public function __invoke(GridProviderInterface $gridProvider, GridViewFactoryInterface $gridViewFactory): JsonResponse
    {
        return new JsonResponse($gridViewFactory->create($gridProvider->get('planet'), new Parameters())->getData());
    }
}
