<?php

namespace App\Form;

use App\Entity\Event;
use App\Entity\TypeTicket;
use App\Entity\Zone;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TypeTicketType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('event', EntityType::class, [
                'class' => Event::class,
                'label' => 'Événement',
                'placeholder' => 'Choisir un événement...',
                'choice_label' => static fn (Event $event): string => sprintf(
                    '%s — %s (%s)',
                    $event->getTitre(),
                    $event->getVenue()?->getNom() ?? '',
                    $event->getDate()?->format('d/m/Y') ?? ''
                ),
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('e')
                    ->leftJoin('e.venue', 'v')->addSelect('v')
                    ->orderBy('e.date', 'DESC'),
            ])
            ->add('zone', EntityType::class, [
                'class' => Zone::class,
                'label' => 'Zone du lieu',
                'placeholder' => 'Choisir une zone...',
                'group_by' => static fn (Zone $zone): string => sprintf(
                    '%s (%s)',
                    $zone->getVenue()?->getNom() ?? 'Sans lieu',
                    $zone->getVenue()?->getVille() ?? ''
                ),
                'choice_label' => static fn (Zone $zone): string => sprintf(
                    '%s (%d places)',
                    $zone->getNom(),
                    $zone->getCapacite()
                ),
                'query_builder' => static fn (EntityRepository $er) => $er->createQueryBuilder('z')
                    ->leftJoin('z.venue', 'v')->addSelect('v')
                    ->orderBy('v.nom', 'ASC')
                    ->addOrderBy('z.nom', 'ASC'),
            ])
            ->add('nom', TextType::class, [
                'label' => 'Intitulé du billet',
                'attr' => ['placeholder' => 'Ex. Standard, Orchestre VIP, Pass Étudiant...'],
            ])
            ->add('prix', MoneyType::class, [
                'label' => 'Prix unitaire',
                'currency' => 'TND',
                'input' => 'string',
                'scale' => 2,
                'attr' => ['placeholder' => 'Ex. 45.00'],
            ])
            ->add('quantiteTotale', IntegerType::class, [
                'label' => 'Quantité totale mise en vente',
                'attr' => [
                    'min' => 1,
                    'placeholder' => 'Ex. 150',
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TypeTicket::class,
        ]);
    }
}
