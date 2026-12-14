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

namespace Sylius\Component\Grid\Tests\Unit\FieldGuesser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesser;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Category;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Country;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Publisher;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Tag;

final class LabelPropertyGuesserTest extends TestCase
{
    #[Test]
    public function it_prefers_to_string(): void
    {
        // Category also has a public "title" property
        $this->assertNull((new LabelPropertyGuesser())->guess(Category::class));
    }

    #[Test]
    public function it_uses_a_common_readable_property(): void
    {
        $this->assertSame('name', (new LabelPropertyGuesser())->guess(Publisher::class), 'getter');
        $this->assertSame('name', (new LabelPropertyGuesser())->guess(Country::class), 'public property');
    }

    #[Test]
    public function it_guesses_nothing_without_readable_label_property(): void
    {
        $this->assertNull((new LabelPropertyGuesser())->guess(Tag::class));
    }

    #[Test]
    public function it_can_be_configured(): void
    {
        $this->assertSame('code', (new LabelPropertyGuesser(['label', 'code']))->guess(Country::class));
        $this->assertSame('slug', (new LabelPropertyGuesser(['slug']))->guess(Tag::class));
    }
}
