<?php

namespace App\Controller\Admin;

use App\Entity\TypeTicket;
use App\Form\TypeTicketType;
use App\Repository\EventRepository;
use App\Repository\TypeTicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/types-billets')]
#[IsGranted('ROLE_ADMIN')]
class TypeTicketController extends AbstractController
{
    #[Route('', name: 'admin_type_ticket_index', methods: ['GET'])]
    public function index(
        Request $request,
        TypeTicketRepository $typeTicketRepository,
        EventRepository $eventRepository,
    ): Response {
        $eventId = $request->query->getInt('event', 0);
        $qb = $typeTicketRepository->createQueryBuilder('tt')
            ->leftJoin('tt.event', 'e')->addSelect('e')
            ->leftJoin('tt.zone', 'z')->addSelect('z')
            ->leftJoin('z.venue', 'v')->addSelect('v')
            ->orderBy('e.date', 'DESC')
            ->addOrderBy('tt.prix', 'ASC');

        if ($eventId > 0) {
            $qb->andWhere('e.id = :eventId')
                ->setParameter('eventId', $eventId);
        }

        return $this->render('admin/type_ticket/index.html.twig', [
            'typeTickets' => $qb->getQuery()->getResult(),
            'events' => $eventRepository->findBy([], ['date' => 'DESC']),
            'selectedEventId' => $eventId,
        ]);
    }

    #[Route('/nouveau', name: 'admin_type_ticket_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        EventRepository $eventRepository,
    ): Response {
        $typeTicket = new TypeTicket();
        $eventId = $request->query->getInt('event', 0);
        if ($eventId > 0) {
            $event = $eventRepository->find($eventId);
            if ($event !== null) {
                $typeTicket->setEvent($event);
            }
        }

        $form = $this->createForm(TypeTicketType::class, $typeTicket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($typeTicket);
            $entityManager->flush();

            $this->addFlash('success', 'Le type de billet a été créé avec succès.');

            return $this->redirectToRoute('admin_event_show', ['id' => $typeTicket->getEvent()->getId()]);
        }

        return $this->render('admin/type_ticket/form.html.twig', [
            'typeTicket' => $typeTicket,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_type_ticket_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        TypeTicket $typeTicket,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(TypeTicketType::class, $typeTicket);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le type de billet a été mis à jour.');

            return $this->redirectToRoute('admin_event_show', ['id' => $typeTicket->getEvent()->getId()]);
        }

        return $this->render('admin/type_ticket/form.html.twig', [
            'typeTicket' => $typeTicket,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_type_ticket_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        TypeTicket $typeTicket,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_type_ticket_' . $typeTicket->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_type_ticket_index');
        }

        if ($typeTicket->getTotalVendu() > 0 || $typeTicket->getTickets()->count() > 0) {
            $this->addFlash('danger', 'Impossible de supprimer ce tarif car des billets ont déjà été vendus.');

            return $this->redirectToRoute('admin_event_show', ['id' => $typeTicket->getEvent()->getId()]);
        }

        $eventId = $typeTicket->getEvent()?->getId();
        $entityManager->remove($typeTicket);
        $entityManager->flush();

        $this->addFlash('success', 'Le type de billet a été supprimé.');

        if ($eventId !== null) {
            return $this->redirectToRoute('admin_event_show', ['id' => $eventId]);
        }

        return $this->redirectToRoute('admin_type_ticket_index');
    }
}
