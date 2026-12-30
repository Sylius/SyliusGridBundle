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

namespace Sylius\Grid\Templating\Helper;

use Sylius\Grid\Definition\Action;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Filter;
use Sylius\Grid\Renderer\GridRendererInterface;
use Sylius\Grid\View\GridView;

class GridHelper
{
    private GridRendererInterface $gridRenderer;

    public function __construct(GridRendererInterface $gridRenderer)
    {
        $this->gridRenderer = $gridRenderer;
    }

    /**
     * @return string
     */
    public function renderGrid(GridView $gridView, ?string $template = null)
    {
        return $this->gridRenderer->render($gridView, $template);
    }

    /**
     * @param mixed $data
     *
     * @return string
     */
    public function renderField(GridView $gridView, Field $field, $data)
    {
        return $this->gridRenderer->renderField($gridView, $field, $data);
    }

    /**
     * @param mixed|null $data
     *
     * @return string
     */
    public function renderAction(GridView $gridView, Action $action, $data = null)
    {
        return $this->gridRenderer->renderAction($gridView, $action, $data);
    }

    /**
     * @return string
     */
    public function renderFilter(GridView $gridView, Filter $filter)
    {
        return $this->gridRenderer->renderFilter($gridView, $filter);
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Templating\Helper\GridHelper::class, false)) {
    class_alias(GridHelper::class, \Sylius\Bundle\GridBundle\Templating\Helper\GridHelper::class);
}
