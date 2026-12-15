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

namespace Sylius\Component\Grid\Twig;

use Sylius\Component\Grid\Theme\GridThemeEngine;
use Sylius\Component\Grid\Twig\TokenParser\GridThemeTokenParser;
use Sylius\Component\Grid\View\GridViewInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @experimental
 */
final class GridThemeExtension extends AbstractExtension
{
    public function __construct(private readonly GridThemeEngine $themeEngine)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'sylius_grid_render_block',
                $this->renderBlock(...),
                ['needs_context' => true, 'is_safe' => ['html']],
            ),
            new TwigFunction('sylius_grid_id', $this->themeEngine->getGridId(...)),
            new TwigFunction('sylius_grid_bulk_form_id', $this->themeEngine->getBulkFormId(...)),
        ];
    }

    public function getTokenParsers(): array
    {
        return [new GridThemeTokenParser()];
    }

    /**
     * Renders a block of the themes of the grid. As an "include", the block gets the variables of the template that
     * renders it (e.g. the "hookable_metadata" of the Twig hooks, or the "this" of a live component), and the given ones.
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $variables
     */
    public function renderBlock(array $context, GridViewInterface $grid, string $blockName, array $variables = []): string
    {
        return $this->themeEngine->renderBlock($grid, $blockName, array_merge($context, $variables, ['grid' => $grid]));
    }

    /**
     * @internal Called by the "sylius_grid_theme" tag
     *
     * @param string|list<string> $themes
     */
    public function addThemes(GridViewInterface $grid, string|array $themes, bool $only = false): void
    {
        $this->themeEngine->addThemes($grid, array_values((array) $themes), $only);
    }
}
