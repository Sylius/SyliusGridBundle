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

namespace Sylius\Grid\Symfony\Config;

use Sylius\Grid\Builder\GridBuilderInterface;
use Symfony\Component\Config\Builder\ConfigBuilderInterface;

/**
 * @psalm-suppress UnrecognizedStatement
 * @psalm-suppress UndefinedClass
 */
if (interface_exists(ConfigBuilderInterface::class)) {
    interface GridConfigInterface extends ConfigBuilderInterface
    {
        public function addGrid(GridBuilderInterface $gridBuilder): self;
    }
} else {
    interface GridConfigInterface
    {
        public function addGrid(GridBuilderInterface $gridBuilder): self;

        /**
         * Gets all configuration represented as an array.
         *
         * @return array<string, mixed>
         */
        public function toArray(): array;

        /**
         * Gets the alias for the extension which config we are building.
         */
        public function getExtensionAlias(): string;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Config\GridConfigInterface::class, false) && !interface_exists(\Sylius\Bundle\GridBundle\Config\GridConfigInterface::class, false)) {
    class_alias(GridConfigInterface::class, \Sylius\Bundle\GridBundle\Config\GridConfigInterface::class);
}
