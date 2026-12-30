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

namespace Sylius\Grid\Doctrine\DBAL;

use Doctrine\DBAL\Connection;
use Sylius\Grid\Data\DataSourceInterface;
use Sylius\Grid\Data\DriverInterface;
use Sylius\Grid\Parameters;

final class Driver implements DriverInterface
{
    public const NAME = 'doctrine/dbal';

    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @param array{
     *     table: string,
     *     aliases: array<string, string>,
     * } $configuration
     */
    public function getDataSource(array $configuration, Parameters $parameters): DataSourceInterface
    {
        if (!array_key_exists('table', $configuration)) {
            throw new \InvalidArgumentException('"table" must be configured.');
        }

        $queryBuilder = $this->connection->createQueryBuilder();
        $queryBuilder
            ->select('o.*')
            ->from($configuration['table'], 'o')
        ;

        foreach ($configuration['aliases'] as $column => $alias) {
            $queryBuilder->addSelect(sprintf('o.%s as %s', $column, $alias));
        }

        return new DataSource($queryBuilder);
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Doctrine\DBAL\Driver::class, false)) {
    class_alias(Driver::class, \Sylius\Bundle\GridBundle\Doctrine\DBAL\Driver::class);
}
