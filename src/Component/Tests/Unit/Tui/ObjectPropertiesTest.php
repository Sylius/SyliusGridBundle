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

namespace Sylius\Component\Grid\Tests\Unit\Tui;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Tui\ObjectProperties;

#[CoversClass(ObjectProperties::class)]
final class ObjectPropertiesTest extends TestCase
{
    #[Test]
    public function it_reads_the_values_as_text(): void
    {
        self::assertSame(
            ['active' => 'true', 'created_at' => '2026-12-22 10:00:00', 'name' => 'Ada', 'none' => ''],
            (new ObjectProperties())->toText(['active' => true, 'created_at' => new \DateTimeImmutable('2026-12-22 10:00:00'), 'name' => 'Ada', 'none' => null]),
        );
    }

    #[Test]
    public function it_drops_the_control_characters_a_terminal_would_run(): void
    {
        self::assertSame(['name' => '[31mAda'], (new ObjectProperties())->toText(['name' => "\e[31mAda\x07"]));
    }

    #[Test]
    public function it_drops_the_control_characters_of_the_keys(): void
    {
        self::assertSame(['a [2J' => 'b'], (new ObjectProperties())->toText(["a\e[2J" => 'b']));
    }
}
