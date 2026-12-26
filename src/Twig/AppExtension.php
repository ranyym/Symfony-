<?php

namespace App\Twig;

use App\Service\CartService;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly RouterInterface $router,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cart_count', [$this, 'getCartCount']),
            new TwigFunction('route_exists', [$this, 'routeExists']),
        ];
    }

    public function getCartCount(): int
    {
        return $this->cartService->getCount();
    }

    public function routeExists(string $name): bool
    {
        return $this->router->getRouteCollection()->get($name) !== null;
    }
}
