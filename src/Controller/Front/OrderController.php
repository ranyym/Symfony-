<?php

namespace App\Controller\Front;

use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\CmdStatut;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use App\Service\PdfTicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commandes')]
#[IsGranted('ROLE_CLIENT')]
class OrderController extends AbstractController
{
    #[Route('', name: 'app_order_index', methods: ['GET'])]
    public function index(OrderRepository $orderRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $orders = $orderRepository->findBy(
            ['user' => $user],
            ['dateCommande' => 'DESC']
        );

        return $this->render('front/order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/{id}', name: 'app_order_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Order $order, PdfTicketService $pdfTicketService): Response
    {
        $this->denyUnlessOwnerOrAdmin($order);

        $qrCodes = [];
        if ($order->getStatut() === CmdStatut::PAYE) {
            foreach ($order->getTickets() as $ticket) {
                $qrCodes[$ticket->getId()] = $pdfTicketService->generateQrDataUri($ticket);
            }
        }

        return $this->render('front/order/show.html.twig', [
            'order' => $order,
            'qrCodes' => $qrCodes,
        ]);
    }

    #[Route('/{id}/annuler', name: 'app_order_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Order $order, Request $request, OrderService $orderService): Response
    {
        $this->denyUnlessOwnerOrAdmin($order);

        if (!$this->isCsrfTokenValid('order_cancel_' . $order->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        try {
            $orderService->cancelOrder($order);
            $this->addFlash('success', sprintf('La commande %s a été annulée et les places ont été remises en vente.', $order->getReference()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
    }

    #[Route('/{id}/pdf', name: 'app_order_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function downloadOrderPdf(Order $order, PdfTicketService $pdfTicketService): Response
    {
        $this->denyUnlessOwnerOrAdmin($order);

        if ($order->getStatut() !== CmdStatut::PAYE) {
            $this->addFlash('warning', 'Les e-billets PDF ne sont disponibles que pour les commandes payées.');

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        $pdfContent = $pdfTicketService->renderOrderTicketsPdf($order);
        $filename = sprintf('tunipass-%s.pdf', $order->getReference());

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    #[Route('/billet/{id}/pdf', name: 'app_ticket_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function downloadTicketPdf(Ticket $ticket, PdfTicketService $pdfTicketService): Response
    {
        $order = $ticket->getOrder();
        if ($order === null) {
            throw $this->createNotFoundException('Commande introuvable pour ce billet.');
        }

        $this->denyUnlessOwnerOrAdmin($order);

        if ($order->getStatut() !== CmdStatut::PAYE) {
            $this->addFlash('warning', 'Ce billet n\'est pas disponible au téléchargement car la commande n\'est pas payée.');

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        }

        $pdfContent = $pdfTicketService->renderSingleTicketPdf($ticket);
        $filename = sprintf('tunipass-%s.pdf', $ticket->getNumTicket());

        return new Response($pdfContent, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
        ]);
    }

    private function denyUnlessOwnerOrAdmin(Order $order): void
    {
        if ($order->getUser() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }
    }
}
