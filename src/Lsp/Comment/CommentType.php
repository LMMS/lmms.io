<?php

declare(strict_types=1);

namespace App\Lsp\Comment;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('text', TextareaType::class, ['empty_data' => '']);

        $builder->get('text')->addModelTransformer(new CallbackTransformer(
            fn (?string $text): string => $text ?? '',
            fn (?string $text): string => html_entity_decode($text ?? ''),
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CommentInput::class]);
    }
}
