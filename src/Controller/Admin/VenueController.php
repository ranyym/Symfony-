<?php

namespace App\Controller\Admin;

use App\Entity\Venue;
use App\Form\VenueType;
use App\Repository\VenueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/lieux')]
#[IsGranted('ROLE_ADMIN')]
class VenueController extends AbstractController
{
    #[Route('', name: 'admin_venue_index', methods: ['GET'])]
    public function index(VenueRepository $venueRepository): Response
    {
        return $this->render('admin/venue/index.html.twig', [
            'venues' => $venueRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'admin_venue_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $venue = new Venue();
        $form = $this->createForm(VenueType::class, $venue);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($venue);
            $entityManager->flush();

            $this->addFlash('success', 'Le lieu a été créé avec succès.');

            return $this->redirectToRoute('admin_venue_index');
        }

        return $this->render('admin/venue/form.html.twig', [
            'venue' => $venue,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_venue_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Venue $venue, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(VenueType::class, $venue);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $zonesUtilisees = $venue->getCapaciteZonesUtilisee();
            if (($venue->getCapaciteMax() ?? 0) < $zonesUtilisees) {
                $this->addFlash(
                    'danger',
                    sprintf(
                        'La capacité maximale (%d) ne peut pas être inférieure à la somme des zones existantes (%d).',
                        $venue->getCapaciteMax(),
                        $zonesUtilisees
                    )
                );

                return $this->render('admin/venue/form.html.twig', [
                    'venue' => $venue,
                    'form' => $form,
                    'isEdit' => true,
                ]);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Le lieu a été mis à jour.');

            return $this->redirectToRoute('admin_venue_index');
        }

        return $this->render('admin/venue/form.html.twig', [
            'venue' => $venue,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'admin_venue_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Venue $venue, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete_venue_' . $venue->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_venue_index');
        }

        if ($venue->getEvents()->count() > 0) {
            $this->addFlash('danger', 'Impossible de supprimer ce lieu car des événements y sont rattachés.');

            return $this->redirectToRoute('admin_venue_index');
        }

        $entityManager->remove($venue);
        $entityManager->flush();

        $this->addFlash('success', 'Le lieu a été supprimé.');

        return $this->redirectToRoute('admin_venue_index');
    }
}
