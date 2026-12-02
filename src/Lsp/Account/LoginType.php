<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LoginType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('_username', TextType::class, [
                'label' => 'Username',
                'attr'  => ['maxlength' => 16, 'autofocus' => true, 'autocomplete' => 'username'],
            ])
            ->add('_password', PasswordType::class, [
                'label' => 'Password',
                'attr'  => ['maxlength' => 20, 'autocomplete' => 'current-password'],
            ])
            ->add('_remember_me', CheckboxType::class, [
                'label'    => 'Keep me logged in',
                'required' => false,
                'data'     => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_field_name' => '_csrf_token',
            'csrf_token_id'   => 'authenticate',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
