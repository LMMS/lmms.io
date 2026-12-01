<?php

declare(strict_types=1);

namespace App\Lsp\Account;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('realname', TextType::class, [
                'label'      => 'Display name',
                'empty_data' => '',
                'attr'       => ['maxlength' => 50, 'autocomplete' => 'name'],
            ])
            ->add('login', TextType::class, [
                'label'      => 'Username',
                'empty_data' => '',
                'help'       => 'Up to 16 characters. It cannot be changed later.',
                'attr'       => ['maxlength' => 16, 'autocomplete' => 'username'],
            ])
            ->add('password', RepeatedType::class, [
                'type'            => PasswordType::class,
                'empty_data'      => '',
                'invalid_message' => 'Password mismatch.',
                'error_mapping'   => ['.' => 'second'],
                'options'         => ['attr' => ['maxlength' => 20, 'autocomplete' => 'new-password']],
                'first_options'   => ['label' => 'Password'],
                'second_options'  => ['label' => 'Confirm password'],
            ])
            ->add('captcha', TextType::class, [
                'label'       => 'Security code',
                'mapped'      => false,
                'constraints' => [
                    new Assert\NotBlank(message: 'Invalid security code.'),
                    new Assert\IdenticalTo($options['captcha'], message: 'Invalid security code.'),
                ],
                'attr'        => ['maxlength' => 6, 'placeholder' => 'Type the code', 'autocomplete' => 'off'],
            ]);

        $builder->get('captcha')->addModelTransformer(new CallbackTransformer(
            fn (?string $code): ?string => $code,
            fn (?string $code): string => strtolower($code ?? ''),
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['data_class' => Registration::class, 'captcha' => ''])
            ->setAllowedTypes('captcha', 'string');
    }
}
