<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\SlugGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProductType extends AbstractType
{
    public function __construct(
        private readonly SlugGenerator $slugGenerator,
        private readonly ProductRepository $productRepository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isNew = !isset($options['data']) || $options['data']->getId() === null;

        $builder
            ->add('name', TextType::class, [
                'label' => 'Product name',
                'required' => true,
                'attr' => ['placeholder' => 'e.g. Nylon harness M beige'],
            ])
            ->add('sku', TextType::class, [
                'label' => 'SKU',
                'required' => true,
                'attr' => ['placeholder' => 'NPS-DOG-001'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choose a category',
                'label' => 'Category',
                'required' => true,
            ])
            ->add('animalType', ChoiceType::class, [
                'label' => 'For',
                'required' => true,
                'choices' => [
                    'Dogs' => 'dog',
                    'Cats' => 'cat',
                    'Dogs & Cats' => 'both',
                ],
            ])
            ->add('shortDescription', TextType::class, [
                'label' => 'Short description',
                'required' => true,
                'attr' => ['placeholder' => 'One-line subtitle'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Full description',
                'required' => false,
                'attr' => ['rows' => 5],
            ])
            ->add('price', NumberType::class, [
                'label' => 'Price (DT)',
                'required' => true,
                'scale' => 3,
                'html5' => true,
                'attr' => ['step' => '0.001', 'min' => '0'],
            ])
            ->add('compareAtPrice', NumberType::class, [
                'label' => 'Old price (DT)',
                'required' => false,
                'scale' => 3,
                'html5' => true,
                'attr' => ['step' => '0.001', 'min' => '0'],
            ])
            ->add('stock', IntegerType::class, [
                'label' => 'Stock',
                'required' => true,
                'attr' => ['min' => 0],
            ])
            ->add('isPromo', CheckboxType::class, [
                'label' => 'Promotion',
                'required' => false,
            ])
            ->add('discountPercent', IntegerType::class, [
                'label' => 'Discount %',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 90],
            ])
            ->add('imageFile', FileType::class, [
                'label' => 'Product photo',
                'mapped' => false,
                'required' => $isNew,
                'constraints' => [
                    new File(
                        maxSize: '3M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Please upload a JPG, PNG or WebP image.',
                    ),
                ],
            ])
        ;

        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event): void {
            $product = $event->getData();
            if ($product instanceof Product && $product->getName() !== null) {
                $product->setSlug($this->slugGenerator->unique(
                    $product->getName(),
                    $this->productRepository,
                    $product->getId(),
                ));
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
