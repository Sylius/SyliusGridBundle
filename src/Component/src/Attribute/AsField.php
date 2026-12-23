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
final class AsField
{
    public const SERVICE_TAG = 'sylius.grid_field';

    public function __construct(
        public readonly ?string $type = null,
    ) {
    }
}

if (!class_exists(\Sylius\Component\Grid\Attribute\AsField::class, false)) {
    class_alias(AsField::class, \Sylius\Component\Grid\Attribute\AsField::class);
}
