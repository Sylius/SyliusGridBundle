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
use App\Entity\Author;
use App\Entity\Book;
use App\Entity\Nationality;
use App\Entity\Price;
use App\Enum\AdminUserStatusEnum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Bundle\GridBundle\Doctrine\ORM\FieldGuesser\FieldGuesser;
use Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface;
use Sylius\Component\Grid\FieldGuesser\GuessedField;
use Sylius\Component\Grid\FieldGuesser\GuessedFieldType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(FieldGuesser::class)]
final class FieldGuesserTest extends KernelTestCase
{
    private FieldGuesserInterface $fieldGuesser;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var FieldGuesserInterface $fieldGuesser */
        $fieldGuesser = self::getContainer()->get('sylius_grid.field_guesser');
        $this->fieldGuesser = $fieldGuesser;
    }

    #[Test]
    public function it_supports_doctrine_entities_only(): void
    {
        $this->assertTrue($this->fieldGuesser->supports(Book::class));
        $this->assertFalse($this->fieldGuesser->supports(self::class), 'Non-mapped classes are not supported');
        $this->assertFalse($this->fieldGuesser->supports('app_book'), 'Non-class codes are not supported');
    }

    #[Test]
    public function it_guesses_columns_embeddables_and_relations_and_skips_generated_identifiers(): void
    {
        $this->assertEquals([
            new GuessedField('title', GuessedFieldType::String),
            new GuessedField('state', GuessedFieldType::String),
            new GuessedField('enabled', GuessedFieldType::Boolean),
            new GuessedField('createdAt', GuessedFieldType::DateTime),
            new GuessedField('updatedAt', GuessedFieldType::DateTime, nullable: true),
            new GuessedField('publishedAt', GuessedFieldType::DateTime, nullable: true),
            new GuessedField('price', GuessedFieldType::Embedded, targetClass: Price::class, fields: [
                new GuessedField('amount', GuessedFieldType::Integer),
                new GuessedField('currencyCode', GuessedFieldType::String),
            ]),
            new GuessedField('author', GuessedFieldType::Relation, nullable: true, targetClass: Author::class),
        ], $this->fieldGuesser->guess(Book::class));
    }

    #[Test]
    public function it_guesses_inverse_side_relation_collections(): void
    {
        $this->assertEquals([
            new GuessedField('name', GuessedFieldType::String),
            new GuessedField('nationality', GuessedFieldType::Relation, nullable: true, targetClass: Nationality::class),
            new GuessedField('books', GuessedFieldType::RelationCollection, targetClass: Book::class, inverseSide: true),
        ], $this->fieldGuesser->guess(Author::class));
    }

    #[Test]
    public function it_guesses_enum_fields(): void
    {
        $this->assertEquals([
            new GuessedField('username', GuessedFieldType::String),
            new GuessedField('status', GuessedFieldType::Enum, enumClass: AdminUserStatusEnum::class),
        ], $this->fieldGuesser->guess(AdminUser::class));
    }
}
