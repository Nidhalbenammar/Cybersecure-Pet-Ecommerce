<?php

namespace App\Form;

use App\Entity\AdoptionRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdoptionRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'Full name',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Email address',
            ])
            ->add('phone', TextType::class, [
                'label' => 'Phone number',
            ])
            ->add('address', TextareaType::class, [
                'label' => 'Your address',
            ])
            ->add('housingType', ChoiceType::class, [
                'label' => 'Housing type',
                'choices' => [
                    'Apartment' => 'Apartment',
                    'House' => 'House',
                    'Other' => 'Other',
                ],
            ])
            ->add('previousPetExperience', TextareaType::class, [
                'label' => 'Previous experience with pets',
                'required' => false,
            ])
            ->add('motivation', TextareaType::class, [
                'label' => 'Why do you want to adopt this animal?',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AdoptionRequest::class,
        ]);
    }
}
