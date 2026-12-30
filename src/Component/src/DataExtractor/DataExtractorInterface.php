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

namespace Sylius\Grid\DataExtractor;

use Sylius\Grid\Definition\Field;

interface DataExtractorInterface
{
    /**
     * @param mixed $data
     *
     * @return mixed
     */
    public function get(Field $field, $data);
}

if (!class_exists(\Sylius\Component\Grid\DataExtractor\DataExtractorInterface::class, false) && !interface_exists(\Sylius\Component\Grid\DataExtractor\DataExtractorInterface::class, false)) {
    class_alias(DataExtractorInterface::class, \Sylius\Component\Grid\DataExtractor\DataExtractorInterface::class);
}
