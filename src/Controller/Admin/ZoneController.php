<?php

namespace App\Controller\Admin;

use App\Entity\Zone;
use App\Form\ZoneType;
use App\Repository\VenueRepository;
use App\Repository\ZoneRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/zones')]
#[IsGranted('ROLE_ADMIN')]
class ZoneController extends AbstractController
{
    #[Route('', name: 'admin_zone_index', methods: ['GET'])]
    public function index(Request $request, ZoneRepository $zoneRepository, VenueRepository $venueRepository): Response
    {
        $venueId = $request->query->getInt('venue', 0);
        $criteria = [];
        if ($venueId > 0) {
            $venue = $venueRepository->find($venueId);
            if ($venue !== null) {
                $criteria['venue'] = $venue;
            }
        }

        return $this->render('admin/zone/index.html.twig', [
            'zones' => $zoneRepository->findBy($criteria, ['venue' => 'ASC', 'nom' => 'ASC']),
            'venues' => $venueRepository->findBy([], ['nom' => 'ASC']),
            'selectedVenueId' => $venueId,
        ]);
    }

    #[Route('/nouveau', name: 'admin_zone_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, VenueRepository $venueRepository): Response
    {
        $zone = new Zone();
        $venueId = $request->query->getInt('venue', 0);
        if ($venueId > 0) {
            $venue = $venueRepository->find($venueId);
            if ($venue !== null) {
                $zone->setVenue($venue);
            }
        }

        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($zone);
            $entityManager->flush();

            $this->addFlash('success', 'La zone a été créée avec succès.');

            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/form.html.twig', [
            'zone' => $zone,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_zone_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Zone $zone, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ZoneType::class, $zone);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'La zone a été mise à jour.');

            return $this->redirectToRoute('admin_zone_index');
        }

        return $this->render('admin/zone/form.html.twig', [
            'zone' => $zone,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_zone_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Zone $zone, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_zone_' . $zone->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_zone_index');
        }

        if ($zone->getTypeTickets()->count() > 0) {
            $this->addFlash('danger', 'Impossible de supprimer cette zone car des types de billets y sont rattachés.');

            return $this->redirectToRoute('admin_zone_index');
        }

        $entityManager->remove($zone);
        $entityManager->flush();

        $this->addFlash('success', 'La zone a été supprimée.');

        return $this->redirectToRoute('admin_zone_index');
    }
}
