<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/orders', name: 'admin_order_')]
final class OrderAdminController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $orders = $entityManager->getRepository(Order::class)->findBy([], ['createdAt' => 'DESC']);
        return $this->render('admin/order/index.html.twig', ['orders' => $orders]);
    }

    #[Route('/{id}/status', name: 'status', methods: ['POST'])]
    public function status(
        Order $order,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        if (!$this->isCsrfTokenValid('order_status_' . $order->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $status = $request->request->get('status');
        if (!in_array($status, ['confirmed', 'cancelled'], true)) {
            throw $this->createNotFoundException('Invalid order status.');
        }

        if ($status === 'confirmed' && $order->getStatus() !== 'confirmed') {
            foreach ($order->getItems() as $item) {
                $product = $item->getProduct();
                if ($product && $item->getQuantity() > $product->getStock()) {
                    $this->addFlash('danger', 'Not enough stock to confirm order #' . $order->getReference() . '.');
                    return $this->redirectToRoute('admin_order_index');
                }
            }
            foreach ($order->getItems() as $item) {
                $product = $item->getProduct();
                if ($product) {
                    $product->setStock($product->getStock() - $item->getQuantity());
                }
            }
        }

        if ($status === 'cancelled' && $order->getStatus() === 'confirmed') {
            foreach ($order->getItems() as $item) {
                $product = $item->getProduct();
                if ($product) {
                    $product->setStock($product->getStock() + $item->getQuantity());
                }
            }
        }

        $order->setStatus($status);
        $entityManager->flush();
        $this->addFlash('success', 'Order ' . $order->getReference() . ' updated successfully.');
        return $this->redirectToRoute('admin_order_index');
    }
}
