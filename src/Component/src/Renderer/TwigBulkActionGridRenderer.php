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

namespace Sylius\Grid\Renderer;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\Parser\ActionOptionsParserInterface;
use Sylius\Grid\Theme\GridThemeEngine;
use Sylius\Grid\View\GridViewInterface;
use Twig\Environment;

final class TwigBulkActionGridRenderer implements BulkActionGridRendererInterface
{
    private Environment $twig;

    /** @var array<string, string> */
    private array $bulkActionTemplates;

    private ?ActionOptionsParserInterface $actionOptionsParser;

    private ?GridThemeEngine $themeEngine;

    /**
     * @param array<string, string> $bulkActionTemplates
     */
    public function __construct(
        Environment $twig,
        array $bulkActionTemplates,
        ?ActionOptionsParserInterface $actionOptionsParser = null,
        ?GridThemeEngine $themeEngine = null,
    ) {
        $this->twig = $twig;
        $this->bulkActionTemplates = $bulkActionTemplates;
        $this->actionOptionsParser = $actionOptionsParser;
        $this->themeEngine = $themeEngine;
    }

    public function renderBulkAction(GridViewInterface $gridView, Action $bulkAction, $data = null): string
    {
        $type = $bulkAction->getType();
        $template = $this->bulkActionTemplates[$type] ?? $this->themeEngine?->findTypeTemplate($gridView, 'bulk_action', $type);
        if (null === $template) {
            throw new \InvalidArgumentException(sprintf('Missing template for bulk action type "%s".', $type));
        }

        $context = [
            'grid' => $gridView,
            'action' => $bulkAction,
            'data' => $data,
        ];

        if (null !== $this->themeEngine) {
            $context['bulk_form_id'] = $this->themeEngine->getBulkFormId($gridView);
        }

        if (null !== $this->actionOptionsParser) {
            $context['options'] = $this->actionOptionsParser->parseActionOptions($bulkAction->getOptions(), $gridView, $data);
        }

        return $this->twig->render($template, $context);
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Renderer\TwigBulkActionGridRenderer::class, false)) {
    class_alias(TwigBulkActionGridRenderer::class, \Sylius\Bundle\GridBundle\Renderer\TwigBulkActionGridRenderer::class);
}
