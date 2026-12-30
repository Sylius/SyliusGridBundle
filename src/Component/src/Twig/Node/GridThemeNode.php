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

namespace Sylius\Grid\Twig\Node;

use Sylius\Grid\Twig\GridThemeExtension;
use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Node;

/**
 * @experimental
 */
#[YieldReady]
final class GridThemeNode extends Node
{
    public function __construct(Node $grid, Node $themes, bool $only, int $lineno)
    {
        parent::__construct(['grid' => $grid, 'themes' => $themes], ['only' => $only], $lineno);
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->addDebugInfo($this)
            ->write(sprintf('$this->env->getExtension(\'%s\')->addThemes(', GridThemeExtension::class))
            ->subcompile($this->getNode('grid'))
            ->raw(', ')
            ->subcompile($this->getNode('themes'))
            ->raw(', ')
            ->raw($this->getAttribute('only') ? 'true' : 'false')
            ->raw(");\n")
        ;
    }
}

if (!class_exists(\Sylius\Component\Grid\Twig\Node\GridThemeNode::class, false)) {
    class_alias(GridThemeNode::class, \Sylius\Component\Grid\Twig\Node\GridThemeNode::class);
}
