<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AccountSettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('realname', TextType::class, [
                'label'      => 'Display name',
                'required'   => false,
                'empty_data' => '',
                'attr'       => ['maxlength' => 50, 'autocomplete' => 'name'],
            ])
            ->add('password', RepeatedType::class, [
                'type'            => PasswordType::class,
                'required'        => false,
                'invalid_message' => 'Password mismatch.',
                'error_mapping'   => ['.' => 'second'],
                'options'         => ['attr' => ['maxlength' => 20, 'autocomplete' => 'new-password']],
                'first_options'   => ['label' => 'New password'],
                'second_options'  => ['label' => 'Confirm new password'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => AccountSettings::class]);
    }
}
