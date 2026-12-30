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

namespace Sylius\Grid\Doctrine;

use Doctrine\DBAL\Query\QueryBuilder as DBALQueryBuilder;
use Doctrine\ODM\PHPCR\Query\Builder\QueryBuilder as ODMQueryBuilder;
use Doctrine\ORM\QueryBuilder as ORMQueryBuilder;
use Sylius\Grid\Data\DataSourceInterface as BaseDataSourceInterface;

interface DataSourceInterface extends BaseDataSourceInterface
{
    public function getQueryBuilder(): ORMQueryBuilder|DBALQueryBuilder|ODMQueryBuilder;
}

if (!class_exists(\Sylius\Bundle\GridBundle\Doctrine\DataSourceInterface::class, false) && !interface_exists(\Sylius\Bundle\GridBundle\Doctrine\DataSourceInterface::class, false)) {
    class_alias(DataSourceInterface::class, \Sylius\Bundle\GridBundle\Doctrine\DataSourceInterface::class);
}
