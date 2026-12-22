<?php

namespace App\Form;

use App\Entity\AdoptionAnimal;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class AdoptionAnimalType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('species', ChoiceType::class, [
                'choices' => [
                    'Dog' => 'Dog',
                    'Cat' => 'Cat',
                    'Other' => 'Other',
                ],
            ])
            ->add('breed', TextType::class)
            ->add('age', IntegerType::class)
            ->add('gender', ChoiceType::class, [
                'choices' => [
                    'Male' => 'Male',
                    'Female' => 'Female',
                ],
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
            ])
           ->add('imageFile', FileType::class, [
    'mapped' => false,
    'required' => false,
    'constraints' => [
        new File(
            maxSize: '3M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
            mimeTypesMessage: 'Please upload a JPG, PNG or WebP image.',
        ),
    ],
])
            ->add('healthStatus', TextType::class)
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Available' => 'available',
                    'Unavailable' => 'unavailable',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AdoptionAnimal::class,
        ]);
    }
}
