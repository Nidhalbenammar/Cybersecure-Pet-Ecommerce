<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cart', name: 'cart_')]
final class CartController extends AbstractController
{
    private const CART_COOKIE = 'np_cart';
    private const CART_COOKIE_LIFETIME = 604800;

    private function getCart(Request $request, SessionInterface $session): array
    {
        $cartCookie = $request->cookies->getString(self::CART_COOKIE);
        $cart = [];

        if ($cartCookie !== '') {
            $decoded = json_decode($cartCookie, true);
            if (is_array($decoded)) {
                $cart = $decoded;
            }
        }

        if ($cart === []) {
            $cart = $session->get('cart', []);
        }

        foreach ($cart as $productId => $quantity) {
            if (!is_numeric($productId) || (int) $quantity < 1) {
                unset($cart[$productId]);
            }
        }

        $session->set('cart', $cart);
        return $cart;
    }

    private function saveCart(Response $response, array $cart): Response
    {
        $value = $cart === [] ? '' : json_encode($cart, JSON_UNESCAPED_SLASHES);
        $response->headers->setCookie(Cookie::create(
            self::CART_COOKIE,
            $value,
            $cart === [] ? time() - 3600 : time() + self::CART_COOKIE_LIFETIME,
            '/',
            null,
            null,
            false,
            false,
            Cookie::SAMESITE_LAX,
        ));
        return $response;
    }

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, SessionInterface $session, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $cart = $this->getCart($request, $session);
        $lines = [];
        $total = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = $entityManager->getRepository(Product::class)->find((int) $productId);
            if (!$product || !$product->isActive()) {
                continue;
            }
            $quantity = max(1, min((int) $quantity, $product->getStock()));
            $subtotal = (float) $product->getPrice() * $quantity;
            $total += $subtotal;
            $lines[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => $subtotal];
        }

        return $this->render('cart/index.html.twig', [
            'lines' => $lines,
            'total' => $total,
        ]);
    }

    #[Route('/add/{id}', name: 'add', methods: ['POST'])]
    public function add(
        Product $product,
        Request $request,
        SessionInterface $session
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if (!$this->isCsrfTokenValid('cart_add_' . $product->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
        if (!$product->isActive() || $product->getStock() < 1) {
            $this->addFlash('danger', 'This product is currently unavailable.');
            return $this->redirectToRoute('app_product_details', ['slug' => $product->getSlug()]);
        }

        $cart = $this->getCart($request, $session);
        $quantity = max(1, $request->request->getInt('quantity', 1));
        $current = (int) ($cart[(string) $product->getId()] ?? 0);
        $cart[(string) $product->getId()] = min($product->getStock(), $current + $quantity);
        $session->set('cart', $cart);

        $this->addFlash('success', 'Product added to your cart.');
        $redirectTo = $request->request->getString('redirectTo');
        if (str_starts_with($redirectTo, '/') && !str_starts_with($redirectTo, '//')) {
            $response = new Response('', 303, ['Location' => $redirectTo]);
            return $this->saveCart($response, $cart);
        }
        return $this->saveCart($this->redirectToRoute('cart_index'), $cart);
    }

    #[Route('/update/{id}', name: 'update', methods: ['POST'])]
    public function update(
        Product $product,
        Request $request,
        SessionInterface $session
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('cart_update_' . $product->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $cart = $this->getCart($request, $session);
        $quantity = $request->request->getInt('quantity');
        if ($quantity < 1) {
            unset($cart[(string) $product->getId()]);
        } else {
            $cart[(string) $product->getId()] = min($quantity, $product->getStock());
        }
        $session->set('cart', $cart);
        return $this->saveCart($this->redirectToRoute('cart_index'), $cart);
    }

    #[Route('/remove/{id}', name: 'remove', methods: ['POST'])]
    public function remove(Product $product, Request $request, SessionInterface $session): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('cart_remove_' . $product->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $cart = $this->getCart($request, $session);
        unset($cart[(string) $product->getId()]);
        $session->set('cart', $cart);
        return $this->saveCart($this->redirectToRoute('cart_index'), $cart);
    }

    #[Route('/confirm', name: 'confirm', methods: ['POST'])]
    public function confirm(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if (!$this->isCsrfTokenValid('cart_confirm', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $cart = $this->getCart($request, $session);
        if ($cart === []) {
            $this->addFlash('danger', 'Your cart is empty.');
            return $this->redirectToRoute('cart_index');
        }

        $order = new Order();
        $order->setUser($this->getUser());
        $total = 0.0;

        foreach ($cart as $productId => $quantity) {
            $product = $entityManager->getRepository(Product::class)->find((int) $productId);
            $quantity = (int) $quantity;
            if (!$product || !$product->isActive() || $quantity < 1) {
                continue;
            }
            if ($quantity > $product->getStock()) {
                $this->addFlash('danger', 'Not enough stock for ' . $product->getName() . '.');
                return $this->redirectToRoute('cart_index');
            }

            $item = new OrderItem();
            $item->setProduct($product);
            $item->setQuantity($quantity);
            $item->setUnitPrice($product->getPrice());
            $order->addItem($item);
            $total += (float) $product->getPrice() * $quantity;
        }

        if ($order->getItems()->isEmpty()) {
            $this->addFlash('danger', 'Your cart no longer contains available products.');
            return $this->redirectToRoute('cart_index');
        }

        $order->setTotal(number_format($total, 3, '.', ''));
        $order->setStatus('pending');
        $entityManager->persist($order);
        $entityManager->flush();
        $session->remove('cart');

        $this->addFlash('success', 'Your order request was sent to the administration.');
        return $this->saveCart($this->redirectToRoute('order_history'), []);
    }
}
