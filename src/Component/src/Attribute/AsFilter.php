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

namespace Sylius\Grid\Attribute;

#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsFilter
{
    public const SERVICE_TAG = 'sylius.grid_filter';

    /**
     * @param class-string $formType The form type class name to use for filter rendering
     */
    public function __construct(
        public readonly string $formType,
        public readonly ?string $type = null,
        public readonly ?string $template = null,
    ) {
    }
}

if (!class_exists(\Sylius\Component\Grid\Attribute\AsFilter::class, false)) {
    class_alias(AsFilter::class, \Sylius\Component\Grid\Attribute\AsFilter::class);
}
