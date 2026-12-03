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

namespace Sylius\Bundle\GridBundle\Tests\Unit\DefaultGrid;

use Sylius\Bundle\GridBundle\FieldGuesser\FieldGuesserInterface;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedField;

final class InMemoryFieldGuesser implements FieldGuesserInterface
{
    /**
     * @param array<string, list<GuessedField>> $fields
     */
    public function __construct(private readonly array $fields)
    {
    }

    public function supports(string $class): bool
    {
        return isset($this->fields[$class]);
    }

    public function guess(string $class): array
    {
        return $this->fields[$class] ?? [];
    }
}
