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

namespace Sylius\Component\Grid\Tests\Unit\Symfony\Form;

use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Symfony\Form\FiltersFormOptions;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validation;

final class FiltersFormOptionsTest extends TestCase
{
    public function testDoesNotSetTheCsrfProtectionWhenTheFormsHaveNone(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->getFormFactory()
        ;

        $options = FiltersFormOptions::get($formFactory);

        $this->assertEquals(['allow_extra_fields' => true, 'required' => false], $options);
    }

    public function testDisablesTheCsrfProtectionWhenTheFormsHaveOne(): void
    {
        $formFactory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addExtension(new CsrfExtension($this->createMock(CsrfTokenManagerInterface::class)))
            ->getFormFactory()
        ;

        $options = FiltersFormOptions::get($formFactory);

        $this->assertEquals(['allow_extra_fields' => true, 'csrf_protection' => false, 'required' => false], $options);
        $this->assertFalse($formFactory->createNamed('criteria', FormType::class, null, $options)->createView()->offsetExists('_token'));
    }
}
