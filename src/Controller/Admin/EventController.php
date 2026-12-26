<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use App\Form\EventType;
use App\Repository\EventRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/evenements')]
#[IsGranted('ROLE_ADMIN')]
class EventController extends AbstractController
{
    #[Route('', name: 'admin_event_index', methods: ['GET'])]
    public function index(EventRepository $eventRepository): Response
    {
        return $this->render('admin/event/index.html.twig', [
            'events' => $eventRepository->findAllWithRelations(),
        ]);
    }

    #[Route('/nouveau', name: 'admin_event_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $event = new Event();
        $event->setDate(new \DateTime('+7 days 20:00'));

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $afficheFile = $form->get('afficheFile')->getData();
            if ($afficheFile instanceof UploadedFile) {
                $event->setAffiche($fileUploader->upload($afficheFile));
            }

            $galleryFiles = $form->get('galleryFiles')->getData() ?? [];
            $images = $event->getImages();
            foreach ($galleryFiles as $galleryFile) {
                if ($galleryFile instanceof UploadedFile) {
                    $images[] = $fileUploader->upload($galleryFile);
                }
            }
            $event->setImages($images);

            $entityManager->persist($event);
            $entityManager->flush();

            $this->addFlash('success', 'L\'événement a été créé avec succès. Vous pouvez maintenant configurer ses tarifs.');

            return $this->redirectToRoute('admin_event_show', ['id' => $event->getId()]);
        }

        return $this->render('admin/event/form.html.twig', [
            'event' => $event,
            'form' => $form,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}', name: 'admin_event_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Event $event): Response
    {
        return $this->render('admin/event/show.html.twig', [
            'event' => $event,
        ]);
    }

    #[Route('/{id}/modifier', name: 'admin_event_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $afficheFile = $form->get('afficheFile')->getData();
            if ($afficheFile instanceof UploadedFile) {
                $oldAffiche = $event->getAffiche();
                $event->setAffiche($fileUploader->upload($afficheFile));
                $fileUploader->remove($oldAffiche);
            }

            $galleryFiles = $form->get('galleryFiles')->getData() ?? [];
            $images = $event->getImages();
            foreach ($galleryFiles as $galleryFile) {
                if ($galleryFile instanceof UploadedFile) {
                    $images[] = $fileUploader->upload($galleryFile);
                }
            }
            $event->setImages($images);

            $entityManager->flush();

            $this->addFlash('success', 'L\'événement a été mis à jour.');

            return $this->redirectToRoute('admin_event_show', ['id' => $event->getId()]);
        }

        return $this->render('admin/event/form.html.twig', [
            'event' => $event,
            'form' => $form,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/image/supprimer', name: 'admin_event_remove_image', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function removeImage(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        if (!$this->isCsrfTokenValid('remove_event_image_' . $event->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_event_edit', ['id' => $event->getId()]);
        }

        $filename = $request->request->getString('image');
        $images = $event->getImages();
        $filtered = array_values(array_filter($images, static fn (string $img): bool => $img !== $filename));

        if (count($filtered) !== count($images)) {
            $event->setImages($filtered);
            $entityManager->flush();
            $fileUploader->remove($filename);
            $this->addFlash('success', 'L\'image a été retirée de la galerie.');
        }

        return $this->redirectToRoute('admin_event_edit', ['id' => $event->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'admin_event_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        if (!$this->isCsrfTokenValid('delete_event_' . $event->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('admin_event_index');
        }

        foreach ($event->getTypeTickets() as $typeTicket) {
            if ($typeTicket->getTotalVendu() > 0 || $typeTicket->getTickets()->count() > 0) {
                $this->addFlash(
                    'danger',
                    'Impossible de supprimer cet événement car des billets ont déjà été réservés ou vendus. Vous pouvez passer son statut à « Annulé ».'
                );

                return $this->redirectToRoute('admin_event_index');
            }
        }

        $oldAffiche = $event->getAffiche();
        $oldImages = $event->getImages();

        $entityManager->remove($event);
        $entityManager->flush();

        $fileUploader->remove($oldAffiche);
        foreach ($oldImages as $img) {
            $fileUploader->remove($img);
        }

        $this->addFlash('success', 'L\'événement a été supprimé.');

        return $this->redirectToRoute('admin_event_index');
    }
}
