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
use Sylius\Component\Grid\FieldGuesser\ChainFieldGuesser;
use Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface;
use Sylius\Component\Grid\FieldGuesser\GuessedField;
use Sylius\Component\Grid\FieldGuesser\GuessedFieldType;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Country;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Publisher;

final class ChainFieldGuesserTest extends TestCase
{
    #[Test]
    public function it_uses_the_first_guesser_supporting_the_class(): void
    {
        $chain = new ChainFieldGuesser([
            $this->createFieldGuesser(Publisher::class, 'name'),
            $this->createFieldGuesser(Publisher::class, 'title'),
            $this->createFieldGuesser(Country::class, 'code'),
        ]);

        $this->assertTrue($chain->supports(Publisher::class));
        $this->assertEquals([new GuessedField('name', GuessedFieldType::String)], $chain->guess(Publisher::class));
        $this->assertEquals([new GuessedField('code', GuessedFieldType::String)], $chain->guess(Country::class));
    }

    #[Test]
    public function it_guesses_no_fields_when_no_guesser_supports_the_class(): void
    {
        $chain = new ChainFieldGuesser([$this->createFieldGuesser(Country::class, 'code')]);

        $this->assertFalse($chain->supports(Publisher::class));
        $this->assertSame([], $chain->guess(Publisher::class));
    }

    private function createFieldGuesser(string $supportedClass, string $fieldName): FieldGuesserInterface
    {
        return new class($supportedClass, $fieldName) implements FieldGuesserInterface {
            public function __construct(private readonly string $supportedClass, private readonly string $fieldName)
            {
            }

            public function supports(string $class): bool
            {
                return $this->supportedClass === $class;
            }

            public function guess(string $class): array
            {
                return [new GuessedField($this->fieldName, GuessedFieldType::String)];
            }
        };
    }
}
