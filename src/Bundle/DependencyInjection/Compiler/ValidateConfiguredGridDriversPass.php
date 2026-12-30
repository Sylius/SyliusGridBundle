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

namespace Sylius\Bundle\GridBundle\DependencyInjection\Compiler;

class_exists(\Sylius\Grid\Symfony\DependencyInjection\Compiler\ValidateConfiguredGridDriversPass::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Symfony\DependencyInjection\Compiler\ValidateConfiguredGridDriversPass" instead. */
    final class ValidateConfiguredGridDriversPass extends \Sylius\Grid\Symfony\DependencyInjection\Compiler\ValidateConfiguredGridDriversPass
    {
    }
}
