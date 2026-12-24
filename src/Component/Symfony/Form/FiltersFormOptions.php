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

namespace Sylius\Component\Grid\Symfony\Form;

use Symfony\Component\Form\FormFactoryInterface;

/** @internal */
final class FiltersFormOptions
{
    /** @return array<string, bool> */
    public static function get(FormFactoryInterface $formFactory): array
    {
        $options = [
            'allow_extra_fields' => true,
            'required' => false,
        ];

        if ($formFactory->createBuilder()->hasOption('csrf_protection')) {
            $options['csrf_protection'] = false;
        }

        return $options;
    }
}
