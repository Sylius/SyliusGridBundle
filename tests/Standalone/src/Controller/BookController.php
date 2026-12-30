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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

final class BookController
{
    public function __invoke(Request $request, GridProviderInterface $gridProvider, GridViewFactoryInterface $gridViewFactory, Environment $twig): Response
    {
        $grid = $gridViewFactory->create($gridProvider->get('book'), new Parameters($request->query->all()));

        return new Response($twig->render('books.html.twig', ['grid' => $grid]));
    }
}
