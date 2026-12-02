<?php

declare(strict_types=1);

namespace App\Lsp\File;

use App\Lsp\Category\Subcategory;
use App\Lsp\Category\SubcategoryRepository;
use App\Lsp\License\License;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FileDetailsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('subcategory', EntityType::class, [
                'label'           => 'Category',
                'class'           => Subcategory::class,
                'query_builder'   => fn (SubcategoryRepository $subcategories) => $subcategories->queryForExtension($options['extension']),
                'choice_label'    => fn (Subcategory $subcategory): string => $subcategory->getCategory()->getName() . ' - ' . $subcategory->getName(),
                'invalid_message' => 'Please choose a category from the list.',
            ])
            ->add('license', EntityType::class, [
                'class'           => License::class,
                'query_builder'   => fn (EntityRepository $licenses) => $licenses->createQueryBuilder('l')->orderBy('l.name'),
                'choice_label'    => 'name',
                'invalid_message' => 'Please choose a license from the list.',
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
