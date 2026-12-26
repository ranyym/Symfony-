<?php

namespace App\Controller\Front;

use App\Entity\User;
use App\Service\CartService;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier')]
class CartController extends AbstractController
{
    #[Route('', name: 'app_cart_index', methods: ['GET'])]
    public function index(CartService $cartService): Response
    {
        return $this->render('front/cart/index.html.twig', [
            'cart' => $cartService->getDetailedCart(),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function add(int $id, Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_add_' . $id, $request->request->getString('_token'))) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => 'Jeton de sécurité invalide. Rechargez la page.'], Response::HTTP_FORBIDDEN);
            }
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_cart_index');
        }

        $quantity = max(1, $request->request->getInt('quantity', 1));

        try {
            $typeTicket = $cartService->add($id, $quantity);
            $message = sprintf('%d billet(s) « %s » ajouté(s) au panier.', $quantity, $typeTicket->getNom());

            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'message' => $message,
                    'cartCount' => $cartService->getCount(),
                ]);
            }

            $this->addFlash('success', $message);
        } catch (\DomainException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
            }

            $this->addFlash('danger', $e->getMessage());
        }

        $referer = $request->headers->get('referer');
        if ($referer) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/modifier/{id}', name: 'app_cart_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(int $id, Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_update_' . $id, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_cart_index');
        }

        $quantity = $request->request->getInt('quantity', 1);

        try {
            $cartService->update($id, $quantity);
            $this->addFlash('success', 'Quantité mise à jour.');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/supprimer/{id}', name: 'app_cart_remove', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function remove(int $id, Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_remove_' . $id, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_cart_index');
        }

        $cartService->remove($id);
        $this->addFlash('success', 'Article retiré du panier.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request, CartService $cartService): Response
    {
        if (!$this->isCsrfTokenValid('cart_clear', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_cart_index');
        }

        $cartService->clear();
        $this->addFlash('info', 'Votre panier a été vidé.');

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/valider', name: 'app_cart_checkout', methods: ['POST'])]
    #[IsGranted('ROLE_CLIENT')]
    public function checkout(Request $request, OrderService $orderService): Response
    {
        if (!$this->isCsrfTokenValid('cart_checkout', $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Jeton CSRF invalide.');

            return $this->redirectToRoute('app_cart_index');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $order = $orderService->createOrderFromCart($user);
            $this->addFlash(
                'success',
                sprintf('Commande %s confirmée ! Vos e-billets PDF avec QR code sont prêts.', $order->getReference())
            );

            return $this->redirectToRoute('app_order_show', ['id' => $order->getId()]);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_cart_index');
        }
    }
}
