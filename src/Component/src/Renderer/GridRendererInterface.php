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
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Filter;
use Sylius\Grid\View\GridViewInterface;

interface GridRendererInterface
{
    /**
     * @return string
     */
    public function render(GridViewInterface $gridView, ?string $template = null);

    /**
     * @param mixed $data
     *
     * @return string
     */
    public function renderField(GridViewInterface $gridView, Field $field, $data);

    /**
     * @param mixed|null $data
     *
     * @return string
     */
    public function renderAction(GridViewInterface $gridView, Action $action, $data = null);

    /**
     * @return string
     */
    public function renderFilter(GridViewInterface $gridView, Filter $filter);
}

if (!class_exists(\Sylius\Component\Grid\Renderer\GridRendererInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Renderer\GridRendererInterface::class, false)) {
    class_alias(GridRendererInterface::class, \Sylius\Component\Grid\Renderer\GridRendererInterface::class);
}
