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

namespace Sylius\Grid\Symfony\Maker;

/**
 * The method is intentionally not named "getCommandAliases", as MakerBundle registers aliases returned by such a method
 * with a hardcoded 'Deprecated alias of "make:test"' description.
 *
 * @internal
 */
interface CommandAliasesAwareInterface
{
    /** @return iterable<string> */
    public static function aliases(): iterable;
}

if (!class_exists(\Sylius\Bundle\GridBundle\Maker\CommandAliasesAwareInterface::class, false) && !interface_exists(\Sylius\Bundle\GridBundle\Maker\CommandAliasesAwareInterface::class, false)) {
    class_alias(CommandAliasesAwareInterface::class, \Sylius\Bundle\GridBundle\Maker\CommandAliasesAwareInterface::class);
}
