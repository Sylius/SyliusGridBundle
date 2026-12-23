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

namespace Sylius\Grid\Definition;

interface ArrayToDefinitionConverterInterface
{
    /**
     * @param array<string, mixed> $configuration
     */
    public function convert(string $code, array $configuration): Grid;
}

if (!class_exists(\Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface::class, false)) {
    class_alias(ArrayToDefinitionConverterInterface::class, \Sylius\Component\Grid\Definition\ArrayToDefinitionConverterInterface::class);
}
