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

namespace Sylius\Component\Grid\Tests\Unit\DefaultGrid;

use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Category;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Country;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Publisher;
use Sylius\Component\Grid\Tests\Dummy\FieldGuesser\Tag;
use Sylius\Component\Grid\Tests\Dummy\TestEnum;

final class Movie
{
    public ?string $title = null;

    public ?string $description = null;

    public int $pageCount = 0;

    public float $price = 0.0;

    public ?\DateTimeInterface $releaseDate = null;

    public ?\DateTimeInterface $opening_time = null;

    public TestEnum $status = TestEnum::A;

    public ?Publisher $publisher = null;

    public ?Publisher $distributor = null;

    public ?Category $category = null;

    public ?Tag $mainTag = null;

    /** @var list<Tag> */
    public array $tags = [];

    public ?Country $origin = null;

    private bool $enabled = true;

    private ?\DateTimeInterface $publishedAt = null;

    /** Mapped but without getter: cannot be displayed. */
    private ?string $internalNote = null;

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getPublishedAt(): ?\DateTimeInterface
    {
        return $this->publishedAt;
    }
}
