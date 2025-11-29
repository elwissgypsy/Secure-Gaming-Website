<?php

namespace App\Form;

use App\Entity\Categories;
use App\Entity\Products;
use App\Repository\CategoriesRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\All;

class ProductsFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
        ->add('name', options:[
            'label' => 'Product Name',
        ])
        ->add('description')
        ->add('price',  options:[
            'label' => 'Price',
            
            
            
            
                
            
        ])
        ->add('stock', options:[
            'label' => 'Stock Unity'
        ])
            
            ->add('categories', EntityType::class, [
                'class' => Categories::class,
                'choice_label' => 'name',
                'group_by' => 'parent.name',
                'query_builder' => function (CategoriesRepository $repository) {
                    return $repository->createQueryBuilder('c')
                        ->where('c.parent IS NOT NULL')
                        ->orderBy('c.name', 'ASC')
                        ->addOrderBy('c.name', 'ASC');
                }
            ])


            ->add('images', FileType::class, [
                'label' => false,
                'multiple' => true,
                'mapped' => false,
                'required' => false,
                //'constraints' => [
                    //new All([
                        //new Image([
                            //'maxWidth' => 1280,
                            //'maxWidthMessage' => 'The image is allowed a maximum width of {{ max_width }}px.',
                        //])
                    //])
                //]
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Products::class,
        ]);
    }
}
