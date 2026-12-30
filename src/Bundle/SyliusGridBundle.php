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

namespace Sylius\Bundle\GridBundle;

use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\GridMutatorPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\InvokableGridPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterDriversPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterFieldTypesPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterFiltersPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterMakerCommandAliasesPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterStubCommandsPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterTestHtmlAttributeExtensionPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterTimezoneParameterPass;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\ValidateConfiguredGridDriversPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class SyliusGridBundle extends Bundle
{
    public const DRIVER_DOCTRINE_ORM = 'doctrine/orm';

    public const DRIVER_DOCTRINE_PHPCR_ODM = 'doctrine/phpcr-odm';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new RegisterDriversPass());
        $container->addCompilerPass(new RegisterFiltersPass());
        $container->addCompilerPass(new RegisterFieldTypesPass());
        $container->addCompilerPass(new RegisterStubCommandsPass());
        // Must run after MakerBundle's MakeCommandRegistrationPass (TYPE_BEFORE_OPTIMIZATION, priority 10)
        $container->addCompilerPass(new RegisterMakerCommandAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 0);
        $container->addCompilerPass(new RegisterTimezoneParameterPass());
        $container->addCompilerPass(new ValidateConfiguredGridDriversPass());
        $container->addCompilerPass(new InvokableGridPass());
        $container->addCompilerPass(new GridMutatorPass());
        // Must run before TwigBundle's TwigEnvironmentPass, which registers the Twig extensions
        $container->addCompilerPass(new RegisterTestHtmlAttributeExtensionPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);
        // Must run before the passes of the application, which may use the former ids, and again after them, as they may register services named after a class
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1024);
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);
    }

    /**
     * @return string[]
     */
    public static function getAvailableDrivers(): array
    {
        return [
            self::DRIVER_DOCTRINE_ORM,
            self::DRIVER_DOCTRINE_PHPCR_ODM,
        ];
    }
}
