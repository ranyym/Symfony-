<?php

namespace App\Service;

use App\Entity\TypeTicket;
use App\Repository\TypeTicketRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class CartService
{
    private const SESSION_KEY = 'tunipass_cart';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly TypeTicketRepository $typeTicketRepository,
    ) {
    }

    public function add(int $typeTicketId, int $quantity = 1): TypeTicket
    {
        if ($quantity <= 0) {
            throw new \DomainException('La quantité doit être supérieure à 0.');
        }

        $typeTicket = $this->typeTicketRepository->find($typeTicketId);
        if (!$typeTicket instanceof TypeTicket) {
            throw new \DomainException('Type de billet introuvable.');
        }

        $cart = $this->getRawCart();
        $newQuantity = ($cart[$typeTicketId] ?? 0) + $quantity;

        if (!$typeTicket->verifierDisponibilite($newQuantity)) {
            $restantes = $typeTicket->calculerPlacesRestantes();
            if ($typeTicket->getEvent() !== null && (!$typeTicket->getEvent()->getStatut()->isReservable() || $typeTicket->getEvent()->isPast())) {
                throw new \DomainException('Cet événement n\'est plus ouvert à la réservation.');
            }
            throw new \DomainException(sprintf(
                'Stock insuffisant pour "%s". Il reste %d place(s) disponible(s).',
                $typeTicket->getNom(),
                $restantes
            ));
        }

        $cart[$typeTicketId] = $newQuantity;
        $this->saveCart($cart);

        return $typeTicket;
    }

    public function update(int $typeTicketId, int $quantity): void
    {
        $cart = $this->getRawCart();
        if (!isset($cart[$typeTicketId])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$typeTicketId]);
            $this->saveCart($cart);

            return;
        }

        $typeTicket = $this->typeTicketRepository->find($typeTicketId);
        if (!$typeTicket instanceof TypeTicket) {
            unset($cart[$typeTicketId]);
            $this->saveCart($cart);
            throw new \DomainException('Ce type de billet n\'est plus disponible.');
        }

        if (!$typeTicket->verifierDisponibilite($quantity)) {
            throw new \DomainException(sprintf(
                'Stock insuffisant pour "%s". Maximum disponible : %d place(s).',
                $typeTicket->getNom(),
                $typeTicket->calculerPlacesRestantes()
            ));
        }

        $cart[$typeTicketId] = $quantity;
        $this->saveCart($cart);
    }

    public function remove(int $typeTicketId): void
    {
        $cart = $this->getRawCart();
        unset($cart[$typeTicketId]);
        $this->saveCart($cart);
    }

    public function clear(): void
    {
        $session = $this->getSession();
        if ($session !== null) {
            $session->remove(self::SESSION_KEY);
        }
    }

    /**
     * @return array<int, int>
     */
    public function getRawCart(): array
    {
        $session = $this->getSession();
        if ($session === null) {
            return [];
        }

        $cart = $session->get(self::SESSION_KEY, []);

        return is_array($cart) ? $cart : [];
    }

    /**
     * @return array{
     *     items: list<array{typeTicket: TypeTicket, quantity: int, subtotal: float}>,
     *     total: float,
     *     count: int
     * }
     */
    public function getDetailedCart(): array
    {
        $cart = $this->getRawCart();
        $items = [];
        $total = 0.0;
        $count = 0;
        $cleaned = false;

        foreach ($cart as $typeTicketId => $quantity) {
            $typeTicket = $this->typeTicketRepository->find((int) $typeTicketId);
            if (!$typeTicket instanceof TypeTicket || $quantity <= 0) {
                unset($cart[$typeTicketId]);
                $cleaned = true;
                continue;
            }

            $subtotal = ((float) $typeTicket->getPrix()) * (int) $quantity;
            $items[] = [
                'typeTicket' => $typeTicket,
                'quantity' => (int) $quantity,
                'subtotal' => $subtotal,
            ];
            $total += $subtotal;
            $count += (int) $quantity;
        }

        if ($cleaned) {
            $this->saveCart($cart);
        }

        return [
            'items' => $items,
            'total' => round($total, 2),
            'count' => $count,
        ];
    }

    public function getCount(): int
    {
        $session = $this->getSession();
        if ($session === null || !$session->isStarted()) {
            return 0;
        }

        $count = 0;
        foreach ($this->getRawCart() as $quantity) {
            $count += max(0, (int) $quantity);
        }

        return $count;
    }

    public function getTotal(): float
    {
        return $this->getDetailedCart()['total'];
    }

    /**
     * @param array<int, int> $cart
     */
    private function saveCart(array $cart): void
    {
        $session = $this->getSession();
        if ($session !== null) {
            $session->set(self::SESSION_KEY, $cart);
        }
    }

    private function getSession(): ?SessionInterface
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null || !$request->hasSession()) {
            return null;
        }

        return $request->getSession();
    }
}
