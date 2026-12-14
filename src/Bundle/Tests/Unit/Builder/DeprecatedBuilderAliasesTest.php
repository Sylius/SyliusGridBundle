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

namespace Sylius\Bundle\GridBundle\Tests\Unit\Builder;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DeprecatedBuilderAliasesTest extends TestCase
{
    #[Test]
    #[IgnoreDeprecations]
    #[DataProvider('provideMovedBuilders')]
    public function it_keeps_the_previous_builder_class_names_as_aliases(string $subNamespace, string $class): void
    {
        $previousClass = 'Sylius\\Bundle\\GridBundle\\Builder\\' . $subNamespace . '\\' . $class;
        $newClass = 'Sylius\\Component\\Grid\\Builder\\' . $subNamespace . '\\' . $class;

        $this->assertTrue(class_exists($previousClass));
        $this->assertSame($newClass, (new \ReflectionClass($previousClass))->getName());
    }

    /** @return iterable<array{string, string}> */
    public static function provideMovedBuilders(): iterable
    {
        yield ['Action', 'Action'];
        yield ['Action', 'ApplyTransitionAction'];
        yield ['Action', 'CreateAction'];
        yield ['Action', 'DeleteAction'];
        yield ['Action', 'ShowAction'];
        yield ['Action', 'UpdateAction'];
        yield ['ActionGroup', 'BulkActionGroup'];
        yield ['ActionGroup', 'ItemActionGroup'];
        yield ['ActionGroup', 'MainActionGroup'];
        yield ['ActionGroup', 'SubItemActionGroup'];
        yield ['Field', 'CallableField'];
        yield ['Field', 'DateTimeField'];
        yield ['Field', 'EnumField'];
        yield ['Field', 'Field'];
        yield ['Field', 'StringField'];
        yield ['Field', 'TwigField'];
        yield ['Filter', 'BooleanFilter'];
        yield ['Filter', 'DateFilter'];
        yield ['Filter', 'EntityFilter'];
        yield ['Filter', 'EnumFilter'];
        yield ['Filter', 'ExistsFilter'];
        yield ['Filter', 'Filter'];
        yield ['Filter', 'MoneyFilter'];
        yield ['Filter', 'SelectFilter'];
        yield ['Filter', 'StringFilter'];
    }
}
