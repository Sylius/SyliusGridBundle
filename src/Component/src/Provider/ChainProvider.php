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

namespace Sylius\Grid\Provider;

use Sylius\Grid\Definition\Grid;
use Sylius\Grid\Exception\UndefinedGridException;

final class ChainProvider implements GridProviderInterface
{
    /** @var iterable<GridProviderInterface> */
    private iterable $providers;

    /**
     * @param iterable<GridProviderInterface> $providers
     */
    public function __construct(iterable $providers)
    {
        $this->providers = $providers;
    }

    public function get(string $code): Grid
    {
        foreach ($this->providers as $provider) {
            try {
                return $provider->get($code);
            } catch (UndefinedGridException $exception) {
            }
        }

        throw new UndefinedGridException($code);
    }
}

if (!class_exists(\Sylius\Component\Grid\Provider\ChainProvider::class, false)) {
    class_alias(ChainProvider::class, \Sylius\Component\Grid\Provider\ChainProvider::class);
}
