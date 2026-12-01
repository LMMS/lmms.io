<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Submission\FileTypeCatalog;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FileDetailsType extends AbstractType
{
    public function __construct(
        private readonly FileTypeCatalog $fileTypes,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $categories = array_column($this->fileTypes->categoriesFor($options['extension']), 'value');
        $licenses   = $this->fileTypes->licenses();

        $builder
            ->add('category', ChoiceType::class, [
                'choices' => array_combine($categories, $categories),
            ])
            ->add('license', ChoiceType::class, [
                'choices' => array_combine($licenses, $licenses),
            ])
            ->add('description', TextareaType::class, [
                'required'   => false,
                'empty_data' => '',
                'attr'       => [
                    'rows'        => 10,
                    'placeholder' => 'Tell people about it: how you made it, what\'s inside, which samples or presets you used… Links to YouTube, SoundCloud and clyp.it become players.',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['data_class' => FileDetails::class])
            ->setRequired('extension')
            ->setAllowedTypes('extension', 'string');
    }
}
