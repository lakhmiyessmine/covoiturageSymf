<?php

namespace App\Form;

use App\Entity\Trajet;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TrajetType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('villeDepart', TextType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('villeArrivee', TextType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('pointDepart', TextType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('pointArrivee', TextType::class, [
                'attr' => ['class' => 'form-control']
            ])
            ->add('dateDepart', DateTimeType::class, [
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control']
            ])
            ->add('prixParPlace', NumberType::class, [
                'attr' => ['class' => 'form-control', 'min' => 0]
            ])
            ->add('placesDisponibles', NumberType::class, [
                'attr' => ['class' => 'form-control', 'min' => 1]
            ])
            ->add('description', TextareaType::class, [
                'required' => false,
                'attr' => ['class' => 'form-control']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Trajet::class,
        ]);
    }
}
