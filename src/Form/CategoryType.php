<?php

namespace App\Form;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Service\SlugGenerator;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class CategoryType extends AbstractType
{
    public function __construct(
        private readonly SlugGenerator $slugGenerator,
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Category name',
                'attr' => ['placeholder' => 'e.g. Dog food, Cat accessories'],
            ])
            ->add('animalType', ChoiceType::class, [
                'label' => 'For',
                'choices' => [
                    'Dogs' => 'dog',
                    'Cats' => 'cat',
                    'Dogs & Cats' => 'both',
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4, 'placeholder' => 'Short description shown in the catalog'],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Category image',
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
            ->add('isActive', CheckboxType::class, [
                'label' => 'Visible on the store',
                'required' => false,
            ])
        ;

        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event): void {
            $category = $event->getData();
            if ($category instanceof Category && $category->getName() !== null) {
                $category->setSlug($this->slugGenerator->unique(
                    $category->getName(),
                    $this->categoryRepository,
                    $category->getId(),
                ));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Category::class,
        ]);
    }
}
