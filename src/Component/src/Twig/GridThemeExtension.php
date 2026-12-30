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

namespace Sylius\Grid\Twig;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\Theme\GridThemeEngine;
use Sylius\Grid\Twig\TokenParser\GridThemeTokenParser;
use Sylius\Grid\View\GridViewInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @experimental
 */
final class GridThemeExtension extends AbstractExtension
{
    public function __construct(
        private readonly GridThemeEngine $themeEngine,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
    ) {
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
            new TwigFunction('sylius_grid_csrf_token', $this->getCsrfToken(...)),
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
        return $this->themeEngine->renderBlock($grid, $blockName, $context, [...$variables, 'grid' => $grid]);
    }

    /**
     * The CSRF token of an action changing resources, which must not be rendered without this protection.
     */
    public function getCsrfToken(Action $action, int|string|\Stringable $tokenId): string
    {
        if (null === $this->csrfTokenManager) {
            throw new \LogicException(sprintf(
                'The template of the "%s" action of type "%s" needs a CSRF token manager. Try running "composer require symfony/security-csrf" and enabling "framework.csrf_protection", or configure another template for this action.',
                $action->getName(),
                $action->getType(),
            ));
        }

        return $this->csrfTokenManager->getToken((string) $tokenId)->getValue();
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

if (!class_exists(\Sylius\Component\Grid\Twig\GridThemeExtension::class, false)) {
    class_alias(GridThemeExtension::class, \Sylius\Component\Grid\Twig\GridThemeExtension::class);
}
