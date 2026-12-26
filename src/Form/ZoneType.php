<?php

namespace App\Form;

use App\Entity\Venue;
use App\Entity\Zone;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ZoneType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('venue', EntityType::class, [
                'class' => Venue::class,
                'label' => 'Lieu associé',
                'placeholder' => 'Choisir un lieu...',
                'choice_label' => static fn (Venue $venue): string => sprintf(
                    '%s (%s) — cap. max %d pl.',
                    $venue->getNom(),
                    $venue->getVille(),
                    $venue->getCapaciteMax()
                ),
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('v')
                    ->orderBy('v.nom', 'ASC'),
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom de la zone',
                'attr' => ['placeholder' => 'Ex. Gradins, Orchestre VIP, Balcon...'],
            ])
            ->add('capacite', IntegerType::class, [
                'label' => 'Capacité de la zone',
                'attr' => [
                    'min' => 1,
                    'placeholder' => 'Ex. 300',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Zone::class,
        ]);
    }
}
