<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\Ticket;
use App\Entity\TypeTicket;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CartService $cartService,
    ) {
    }

    public function createOrderFromCart(User $user): Order
    {
        $rawCart = $this->cartService->getRawCart();
        if ($rawCart === []) {
            throw new \DomainException('Votre panier est vide.');
        }

        /** @var Order $order */
        $order = $this->entityManager->wrapInTransaction(function () use ($user, $rawCart): Order {
            $order = (new Order())->setUser($user);

            foreach ($rawCart as $typeTicketId => $quantity) {
                $qty = (int) $quantity;
                if ($qty <= 0) {
                    continue;
                }

                $typeTicket = $this->entityManager->find(TypeTicket::class, (int) $typeTicketId, LockMode::PESSIMISTIC_WRITE);
                if (!$typeTicket instanceof TypeTicket) {
                    throw new \DomainException('Un type de billet de votre panier n\'existe plus.');
                }

                if (!$typeTicket->verifierDisponibilite($qty)) {
                    $event = $typeTicket->getEvent();
                    if ($event !== null && (!$event->getStatut()->isReservable() || $event->isPast())) {
                        throw new \DomainException(sprintf(
                            'Les réservations sont clôturées pour l\'événement "%s".',
                            $event->getTitre()
                        ));
                    }
                    throw new \DomainException(sprintf(
                        'Stock insuffisant pour "%s" (%d place(s) restante(s)).',
                        $typeTicket->getNom(),
                        $typeTicket->calculerPlacesRestantes()
                    ));
                }

                $startSeat = $typeTicket->getTotalVendu() + 1;
                $zonePrefix = strtoupper(substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $typeTicket->getZone()?->getNom()), 0, 3));
                if ($zonePrefix === '') {
                    $zonePrefix = 'PLC';
                }

                for ($i = 0; $i < $qty; ++$i) {
                    $ticket = (new Ticket())
                        ->setTypeTicket($typeTicket)
                        ->setPrixUnitaire((string) $typeTicket->getPrix())
                        ->setNumPlace(sprintf('%s-%03d', $zonePrefix, $startSeat + $i));
                    $order->addTicket($ticket);
                }

                $typeTicket->incrementerTotalVendu($qty);
            }

            if ($order->getTickets()->count() === 0) {
                throw new \DomainException('Aucun billet valide dans votre panier.');
            }

            $order->valider();
            $this->entityManager->persist($order);
            $this->entityManager->flush();

            return $order;
        });

        $this->cartService->clear();

        return $order;
    }

    public function cancelOrder(Order $order): void
    {
        if (!$order->isCancellable()) {
            throw new \DomainException('Cette commande ne peut plus être annulée.');
        }

        $this->entityManager->wrapInTransaction(function () use ($order): void {
            foreach ($order->getTickets() as $ticket) {
                $typeTicket = $ticket->getTypeTicket();
                if ($typeTicket !== null) {
                    $typeTicket->decrementerTotalVendu(1);
                }
            }

            $order->annuler();
            $this->entityManager->flush();
        });
    }
}
