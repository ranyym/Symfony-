<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Venue;
use App\Enum\EventStatut;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

class EventType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre de l\'événement',
                'attr' => ['placeholder' => 'Ex. Nuit Symphonique de Carthage'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description complète',
                'attr' => [
                    'rows' => 5,
                    'placeholder' => 'Présentez le programme, les artistes/intervenants et les informations pratiques...',
                ],
            ])
            ->add('date', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
            ])
            ->add('statut', EnumType::class, [
                'class' => EventStatut::class,
                'label' => 'Statut',
                'choice_label' => static fn (EventStatut $statut): string => $statut->label(),
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie...',
                'choice_label' => 'nom',
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('c')
                    ->orderBy('c.nom', 'ASC'),
            ])
            ->add('venue', EntityType::class, [
                'class' => Venue::class,
                'label' => 'Lieu',
                'placeholder' => 'Choisir un lieu...',
                'choice_label' => static fn (Venue $v): string => sprintf('%s (%s)', $v->getNom(), $v->getVille()),
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('v')
                    ->orderBy('v.nom', 'ASC'),
            ])
            ->add('afficheFile', FileType::class, [
                'label' => 'Affiche principale (JPG, PNG, WEBP, max 5 Mo)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                        mimeTypesMessage: 'Veuillez importer une image valide (JPG, PNG, WEBP ou GIF).',
                    ),
                ],
            ])
            ->add('galleryFiles', FileType::class, [
                'label' => 'Galerie photos (plusieurs images possibles)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'constraints' => [
                    new All([
                        new File(
                            maxSize: '5M',
                            mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
                            mimeTypesMessage: 'Chaque fichier de la galerie doit être une image valide (JPG, PNG, WEBP ou GIF).',
                        ),
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Event::class,
        ]);
    }
}
