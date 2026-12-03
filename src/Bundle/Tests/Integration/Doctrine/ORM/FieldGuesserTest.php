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

namespace Sylius\Bundle\GridBundle\Tests\Integration\Doctrine\ORM;

use App\Entity\AdminUser;
use App\Entity\Book;
use App\Entity\Price;
use App\Enum\AdminUserStatusEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Bundle\GridBundle\Doctrine\ORM\FieldGuesser;
use Sylius\Bundle\GridBundle\FieldGuesser\FieldGuesserInterface;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedField;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedFieldType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(FieldGuesser::class)]
final class FieldGuesserTest extends KernelTestCase
{
    private FieldGuesserInterface $fieldGuesser;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var FieldGuesserInterface $fieldGuesser */
        $fieldGuesser = self::getContainer()->get('sylius.grid.field_guesser');
        $this->fieldGuesser = $fieldGuesser;
    }

    #[Test]
    public function it_supports_doctrine_entities_only(): void
    {
        $this->assertTrue($this->fieldGuesser->supports(Book::class));
        $this->assertFalse($this->fieldGuesser->supports(Price::class), 'Embeddables are not supported');
        $this->assertFalse($this->fieldGuesser->supports(self::class), 'Non-mapped classes are not supported');
        $this->assertFalse($this->fieldGuesser->supports('app_book'), 'Non-class codes are not supported');
    }

    #[Test]
    public function it_guesses_scalar_and_date_fields_and_skips_identifiers_associations_and_embeddables(): void
    {
        $this->assertEquals([
            new GuessedField('title', GuessedFieldType::String),
            new GuessedField('state', GuessedFieldType::String),
            new GuessedField('enabled', GuessedFieldType::Boolean),
            new GuessedField('createdAt', GuessedFieldType::DateTime),
            new GuessedField('updatedAt', GuessedFieldType::DateTime),
            new GuessedField('publishedAt', GuessedFieldType::DateTime),
        ], $this->fieldGuesser->guess(Book::class));
    }

    #[Test]
    public function it_guesses_enum_fields(): void
    {
        $this->assertEquals([
            new GuessedField('username', GuessedFieldType::String),
            new GuessedField('status', GuessedFieldType::Enum, AdminUserStatusEnum::class),
        ], $this->fieldGuesser->guess(AdminUser::class));
    }
}
