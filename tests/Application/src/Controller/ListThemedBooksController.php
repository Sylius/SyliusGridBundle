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

namespace App\Controller;

use Sylius\Component\Grid\View\GridViewInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Renders the book grid with its themes only (see the "themed" templates), without any template of the application.
 */
final class ListThemedBooksController extends AbstractController
{
    use GridTrait;

    #[Route(path: '/themed/books', name: 'app_themed_book_index', methods: ['GET'], defaults: ['template' => 'themed/index.html.twig'])]
    #[Route(path: '/themed/books-with-page-theme', name: 'app_themed_book_index_with_page_theme', methods: ['GET'], defaults: ['template' => 'themed/index_with_page_theme.html.twig'])]
    #[Route(path: '/themed/books-bootstrap-5', name: 'app_themed_book_index_bootstrap_5', methods: ['GET'], defaults: ['template' => 'themed/index_with_framework_theme.html.twig', 'theme' => 'bootstrap_5'])]
    #[Route(path: '/themed/books-tailwind', name: 'app_themed_book_index_tailwind', methods: ['GET'], defaults: ['template' => 'themed/index_with_framework_theme.html.twig', 'theme' => 'tailwind'])]
    #[Route(path: '/themed/books-by-blocks', name: 'app_themed_book_index_by_blocks', methods: ['GET'], defaults: ['template' => 'themed/index_by_blocks.html.twig'])]
    #[Route(path: '/themed/books-with-subitem-actions', name: 'app_themed_book_index_with_subitem_actions', methods: ['GET'], defaults: ['template' => 'themed/index_with_framework_theme.html.twig', 'theme' => 'bootstrap_5', 'gridName' => 'app_book_with_subitem_actions'])]
    public function __invoke(string $template, ?string $theme = null, string $gridName = 'app_book'): Response
    {
        return $this->render($template, [
            'grid' => $this->getGridView($gridName),
            'theme' => $theme,
        ]);
    }

    /**
     * Renders the same grid three times, the last one with an id given by the page.
     */
    #[Route(path: '/themed/books-three-times', name: 'app_themed_book_index_three_times', methods: ['GET'])]
    public function threeTimes(): Response
    {
        return $this->render('themed/index_three_times.html.twig', [
            'grids' => array_map(fn (): GridViewInterface => $this->getGridView('app_book_with_subitem_actions'), range(1, 3)),
        ]);
    }

    #[Route(path: '/themed/live-books', name: 'app_themed_live_book_index', methods: ['GET'])]
    #[Route(path: '/themed/live-books-bootstrap-5', name: 'app_themed_live_book_index_bootstrap_5', methods: ['GET'], defaults: ['componentName' => 'bootstrap_book_grid'])]
    public function live(string $componentName = 'themed_book_grid'): Response
    {
        return $this->render('themed/live_index.html.twig', [
            'component_name' => $componentName,
        ]);
    }
}
