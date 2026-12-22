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

namespace Sylius\Bundle\GridBundle\Tests\Functional\Tui;

use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\FormInputs;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class FormInputsTest extends KernelTestCase
{
    private FormFactoryInterface $formFactory;

    private FormInputs $formInputs;

    protected function setUp(): void
    {
        self::bootKernel();

        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get('form.factory');
        $this->formFactory = $formFactory;

        /** @var FormInputs $formInputs */
        $formInputs = self::getContainer()->get('sylius_grid.tui.form_inputs');
        $this->formInputs = $formInputs;
    }

    #[Test]
    public function it_adds_an_empty_entry_to_a_collection_open_to_new_ones(): void
    {
        $inputs = $this->inputsByKey($this->formInputs->fromForm($this->form(['tags' => ['php', 'tui']])));

        self::assertSame(['tags.0', 'tags.1', 'tags.2', 'avatar'], array_keys($inputs));
        unset($inputs['avatar']);
        self::assertSame(['#1', '#2', '#3'], array_values(array_map(static fn (FormInput $input): string => $input->label, $inputs)));
        self::assertSame(['php', 'tui', ''], array_values(array_map(static fn (FormInput $input): string|array => $input->value, $inputs)));
        self::assertSame('tags.2', $inputs['tags.2']->entry);
    }

    #[Test]
    public function it_submits_the_entries_filled_only(): void
    {
        $inputs = $this->formInputs->fromForm($this->form(['tags' => ['php', 'tui']]));

        // The empty entry is not added, an emptied one is removed, a filled one is added; no file is sent as null, as by a browser
        self::assertSame(['tags' => ['0' => 'php', '1' => 'tui'], 'avatar' => null], $this->formInputs->toData($inputs, []));
        self::assertSame(['tags' => ['0' => 'php', '2' => 'sylius'], 'avatar' => null], $this->formInputs->toData($inputs, ['tags.1' => '', 'tags.2' => 'sylius']));

        $form = $this->form(['tags' => ['php', 'tui']]);
        $form->submit($this->formInputs->toData($inputs, ['tags.1' => '', 'tags.2' => 'sylius']));

        self::assertSame(['php', 'sylius'], array_values($form->getData()['tags']));
    }

    #[Test]
    public function it_uploads_a_copy_of_the_file_of_a_path(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'avatar');
        file_put_contents((string) $file, 'an avatar');
        $inputs = $this->formInputs->fromForm($this->form([]));
        $input = $this->inputsByKey($inputs)['avatar'];

        self::assertSame(FormInput::FILE, $input->kind);
        self::assertNull($this->formInputs->toData($inputs, [])['avatar']);

        $upload = $this->formInputs->toData($inputs, ['avatar' => (string) $file])['avatar'];

        self::assertInstanceOf(UploadedFile::class, $upload);
        self::assertSame(basename((string) $file), $upload->getClientOriginalName());
        self::assertNotSame($file, $upload->getPathname());
        self::assertSame('an avatar', file_get_contents($upload->getPathname()));
        // A path that is not a file is submitted as it is, for the form to refuse it
        self::assertSame('/no/such/file', $this->formInputs->toData($inputs, ['avatar' => '/no/such/file'])['avatar']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return FormInterface<array<string, mixed>>
     */
    private function form(array $data): FormInterface
    {
        return $this->formFactory->createNamed('profile', FormType::class, $data, ['csrf_protection' => false])
            ->add('tags', CollectionType::class, [
                'entry_type' => TextType::class,
                'allow_add' => true,
                'allow_delete' => true,
            ])
            ->add('avatar', FileType::class, ['required' => false])
        ;
    }

    /**
     * @param list<FormInput> $inputs
     *
     * @return array<string, FormInput>
     */
    private function inputsByKey(array $inputs): array
    {
        return array_combine(array_map(static fn (FormInput $input): string => $input->getKey(), $inputs), $inputs);
    }
}
