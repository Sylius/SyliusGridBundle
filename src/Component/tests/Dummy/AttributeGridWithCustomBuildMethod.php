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

namespace Sylius\Grid\Tests\Dummy;

use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Grid\Attribute\AsGrid;
use Sylius\Grid\Builder\Field\StringField;
use Sylius\Grid\Builder\GridBuilderInterface;

#[AsGrid(resourceClass: Foo::class, buildMethod: 'customBuild')]
final class AttributeGridWithCustomBuildMethod extends AbstractGrid
{
    public function customBuild(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder->addField(StringField::create('foo'));
    }
}
