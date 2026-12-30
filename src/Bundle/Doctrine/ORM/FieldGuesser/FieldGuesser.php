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

namespace Sylius\Bundle\GridBundle\Doctrine\ORM\FieldGuesser;

class_exists(\Sylius\Grid\Doctrine\ORM\FieldGuesser\FieldGuesser::class);

if (false) {
    /** @deprecated since Sylius Grid 1.17, use "\Sylius\Grid\Doctrine\ORM\FieldGuesser\FieldGuesser" instead. */
    final class FieldGuesser extends \Sylius\Grid\Doctrine\ORM\FieldGuesser\FieldGuesser
    {
    }
}
