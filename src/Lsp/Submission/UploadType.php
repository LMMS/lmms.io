<?php

declare(strict_types=1);

namespace App\Lsp\Submission;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType as FileField;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;

final class UploadType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('file', FileField::class, [
                'label'       => false,
                'constraints' => [new Assert\NotNull(message: 'No file specified.')],
            ])
            ->add('nocopyright', CheckboxType::class, [
                'label'       => 'This upload does not violate any existing copyright, law or trademark',
                'constraints' => [new Assert\IsTrue(message: 'Copyrighted content is forbidden.')],
            ]);
    }
}
