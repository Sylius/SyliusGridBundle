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

namespace Sylius\Grid\Twig\TokenParser;

use Sylius\Grid\Twig\Node\GridThemeNode;
use Twig\Node\Expression\AbstractExpression;
use Twig\Node\Expression\ArrayExpression;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * {% sylius_grid_theme grid 'theme.html.twig' %}
 * {% sylius_grid_theme grid 'first.html.twig' 'second.html.twig' %}
 * {% sylius_grid_theme grid with ['first.html.twig', 'second.html.twig'] %}
 * {% sylius_grid_theme grid with ['theme.html.twig'] only %} (without the configured themes)
 *
 * @experimental
 */
final class GridThemeTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $lineno = $token->getLine();
        $stream = $this->parser->getStream();

        $grid = $this->parseExpression();
        $only = false;

        if ($stream->nextIf(Token::NAME_TYPE, 'with')) {
            $themes = $this->parseExpression();
            $only = null !== $stream->nextIf(Token::NAME_TYPE, 'only');
        } else {
            $themes = new ArrayExpression([], $stream->getCurrent()->getLine());

            do {
                $themes->addElement($this->parseExpression());
            } while (!$stream->test(Token::BLOCK_END_TYPE));
        }

        $stream->expect(Token::BLOCK_END_TYPE);

        return new GridThemeNode($grid, $themes, $only, $lineno);
    }

    public function getTag(): string
    {
        return 'sylius_grid_theme';
    }

    private function parseExpression(): AbstractExpression
    {
        // Twig 3.21+ parses the expressions from the parser itself
        if (method_exists($this->parser, 'parseExpression')) {
            return $this->parser->parseExpression();
        }

        $expression = $this->parser->getExpressionParser()->parseExpression();
        if (!$expression instanceof AbstractExpression) {
            throw new \LogicException(sprintf('The "%s" tag expects expressions.', $this->getTag()));
        }

        return $expression;
    }
}

if (!class_exists(\Sylius\Component\Grid\Twig\TokenParser\GridThemeTokenParser::class, false)) {
    class_alias(GridThemeTokenParser::class, \Sylius\Component\Grid\Twig\TokenParser\GridThemeTokenParser::class);
}
