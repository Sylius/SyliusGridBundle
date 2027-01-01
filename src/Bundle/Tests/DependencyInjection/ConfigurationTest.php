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

namespace Sylius\Bundle\GridBundle\Tests\DependencyInjection;

use Matthias\SymfonyConfigTest\PhpUnit\ConfigurationTestCaseTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\GridBundle\DependencyInjection\Configuration;
use Sylius\Bundle\GridBundle\Doctrine\ORM\Driver;

final class ConfigurationTest extends TestCase
{
    use ConfigurationTestCaseTrait;

    #[Test]
    public function it_requires_only_grid_name(): void
    {
        $this->assertProcessedConfigurationEquals(
            [[
                'grids' => [
                    'sylius_admin_tax_category' => null,
                ],
            ]],
            [
                'grids' => [
                    'sylius_admin_tax_category' => [
                        'driver' => [
                            'name' => Driver::NAME,
                            'options' => [],
                        ],
                        'sorting' => [],
                        'limits' => [],
                        'fields' => [],
                        'filters' => [],
                        'actions' => [],
                    ],
                ],
            ],
            'grids',
        );
    }

    #[Test]
    public function it_configures_no_default_drivers(): void
    {
        $this->assertProcessedConfigurationEquals(
            [[]],
            ['drivers' => []],
            'drivers',
        );
    }

    #[Test]
    public function its_drivers_can_be_customized(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['drivers' => [
                    'doctrine/orm',
                ]],
            ],
            [
                'drivers' => [
                    'doctrine/orm',
                ],
            ],
            'drivers',
        );
    }

    #[Test]
    public function it_has_empty_action_and_filter_templates_by_default(): void
    {
        $this->assertProcessedConfigurationEquals(
            [[]],
            [
                'templates' => [
                    'action' => [],
                    'filter' => [],
                    'bulk_action' => [],
                ],
            ],
            'templates',
        );
    }

    #[Test]
    public function its_driver_cannot_be_empty(): void
    {
        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'driver' => [
                        'name' => null,
                    ],
                ],
            ],
        ]]);
    }

    #[Test]
    public function it_requires_field_type_to_be_defined(): void
    {
        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'fields' => [
                        'code' => [
                            'label' => 'Internal code',
                        ],
                    ],
                ],
            ],
        ]]);
    }

    #[Test]
    public function its_base_sorting_can_be_overwritten(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'sorting' => ['code' => 'asc'],
                    ],
                ]],
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'sorting' => ['name' => 'desc'],
                    ],
                ]],
            ],
            ['grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => ['name' => 'desc'],
                ],
            ]],
            'grids.*.sorting',
        );

        $this->assertProcessedConfigurationEquals(
            [
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'sorting' => ['code' => 'asc'],
                    ],
                ]],
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'sorting' => null,
                    ],
                ]],
            ],
            ['grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => [],
                ],
            ]],
            'grids.*.sorting',
        );
    }

    #[Test]
    public function its_sorting_order_can_be_only_ascending_or_descending(): void
    {
        $this->assertConfigurationIsValid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => ['code' => 'asc'],
                ],
            ],
        ]]);

        $this->assertConfigurationIsValid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => ['code' => 'desc'],
                ],
            ],
        ]]);

        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => ['code' => 'left'],
                ],
            ],
        ]]);

        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'sorting' => ['code' => null],
                ],
            ],
        ]]);
    }

    #[Test]
    public function its_limits_can_only_be_a_collection_of_integers(): void
    {
        $this->assertConfigurationIsValid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [10],
                ],
            ],
        ]]);

        $this->assertConfigurationIsValid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [10, 25],
                ],
            ],
        ]]);

        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [10.0, 25.0],
                ],
            ],
        ]]);

        $this->assertConfigurationIsInvalid([[
            'grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [10, 25, 'surprise!'],
                ],
            ],
        ]]);
    }

    #[Test]
    public function its_base_limits_can_be_overwritten(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'limits' => [10, 25],
                    ],
                ]],
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'limits' => [6, 12, 24],
                    ],
                ]],
            ],
            ['grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [6, 12, 24],
                ],
            ]],
            'grids.*.limits',
        );

        $this->assertProcessedConfigurationEquals(
            [
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'limits' => [10, 25, 50],
                    ],
                ]],
                ['grids' => [
                    'sylius_admin_tax_category' => [
                        'limits' => null,
                    ],
                ]],
            ],
            ['grids' => [
                'sylius_admin_tax_category' => [
                    'limits' => [],
                ],
            ]],
            'grids.*.limits',
        );
    }

    #[Test]
    public function it_should_throw_an_exception_if_an_invalid_driver_is_enabled(): void
    {
        $this->assertConfigurationIsInvalid([[
            'drivers' => ['doctrine/orm', 'foo/invalid'],
        ]]);
    }

    #[Test]
    public function it_has_default_limits(): void
    {
        $this->assertProcessedConfigurationEquals(
            [[]],
            ['defaults' => ['limits' => [10, 25, 50]]],
            'defaults',
        );
    }

    #[Test]
    public function it_replaces_default_limits_instead_of_merging_them(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['defaults' => ['limits' => [10, 25, 50, 100]]],
                ['defaults' => ['limits' => [20, 40]]],
            ],
            ['defaults' => ['limits' => [20, 40]]],
            'defaults.limits',
        );
    }

    #[Test]
    public function its_default_limits_can_only_be_a_collection_of_positive_integers(): void
    {
        $this->assertConfigurationIsValid([['defaults' => ['limits' => []]]]);
        $this->assertConfigurationIsValid([['defaults' => ['limits' => [5, 15]]]]);

        $this->assertPartialConfigurationIsInvalid([['defaults' => ['limits' => [0, 10]]]], 'defaults');
        $this->assertPartialConfigurationIsInvalid([['defaults' => ['limits' => [-10]]]], 'defaults');
        $this->assertPartialConfigurationIsInvalid([['defaults' => ['limits' => [10.0]]]], 'defaults');
        $this->assertPartialConfigurationIsInvalid([['defaults' => ['limits' => ['surprise!']]]], 'defaults');
    }

    #[Test]
    public function it_has_default_grid_defaults(): void
    {
        $this->assertProcessedConfigurationEquals(
            [[]],
            [
                'default_grid' => [
                    'actions' => ['create', 'update', 'delete', 'bulk_delete'],
                    'limits' => [],
                    'boolean_template' => null,
                    'search_filter' => true,
                ],
            ],
            'default_grid',
        );
    }

    #[Test]
    public function it_replaces_default_grid_actions_and_limits_instead_of_merging_them(): void
    {
        $this->assertProcessedConfigurationEquals(
            [
                ['default_grid' => ['actions' => ['create', 'update'], 'limits' => [20]]],
                ['default_grid' => ['actions' => ['show'], 'limits' => [5, 10], 'boolean_template' => 'field/boolean.html.twig', 'search_filter' => false]],
            ],
            [
                'default_grid' => [
                    'actions' => ['show'],
                    'limits' => [5, 10],
                    'boolean_template' => 'field/boolean.html.twig',
                    'search_filter' => false,
                ],
            ],
            'default_grid',
        );
    }

    #[Test]
    public function it_does_not_allow_unknown_default_grid_actions(): void
    {
        $this->assertPartialConfigurationIsInvalid(
            [['default_grid' => ['actions' => ['archive']]]],
            'default_grid',
        );
    }

    protected function getConfiguration(): Configuration
    {
        return new Configuration();
    }
}
