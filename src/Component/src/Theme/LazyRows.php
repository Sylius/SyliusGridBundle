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

namespace Sylius\Grid\Theme;

/**
 * The rows of a grid whose data cannot be counted, e.g. a generator, which can be iterated only once: they are read when
 * a block first counts or iterates them, and kept to be counted and iterated again.
 *
 * @internal
 *
 * @implements \IteratorAggregate<int, mixed>
 */
final class LazyRows implements \Countable, \IteratorAggregate
{
    /** @var list<mixed>|null */
    private ?array $rows = null;

    /**
     * @param \Traversable<mixed> $data
     */
    public function __construct(private readonly \Traversable $data)
    {
    }

    public function count(): int
    {
        return count($this->getRows());
    }

    /**
     * @return \ArrayIterator<int, mixed>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->getRows());
    }

    /**
     * @return list<mixed>
     */
    private function getRows(): array
    {
        return $this->rows ??= iterator_to_array($this->data, false);
    }
}

if (!class_exists(\Sylius\Component\Grid\Theme\LazyRows::class, false)) {
    class_alias(LazyRows::class, \Sylius\Component\Grid\Theme\LazyRows::class);
}
