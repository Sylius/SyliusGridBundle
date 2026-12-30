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

namespace Sylius\Grid\Parser;

interface OptionsParserInterface
{
    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    public function parseOptions(array $parameters): array;
}

if (!class_exists(\Sylius\Bundle\GridBundle\Parser\OptionsParserInterface::class, false) && !interface_exists(\Sylius\Bundle\GridBundle\Parser\OptionsParserInterface::class, false)) {
    class_alias(OptionsParserInterface::class, \Sylius\Bundle\GridBundle\Parser\OptionsParserInterface::class);
}
