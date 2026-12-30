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

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final class AsGridMutator
{
    public function __construct(
        public readonly string $grid,
        public readonly ?int $priority = null,
    ) {
    }
}

if (!class_exists(\Sylius\Component\Grid\Attribute\AsGridMutator::class, false)) {
    class_alias(AsGridMutator::class, \Sylius\Component\Grid\Attribute\AsGridMutator::class);
}
