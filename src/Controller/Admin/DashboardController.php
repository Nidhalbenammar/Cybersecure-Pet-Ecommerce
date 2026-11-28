<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class DashboardController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository, ProductRepository $productRepository): Response
    {
        return $this->render('admin/dashboard/index.html.twig', [
            'categoryCount' => $categoryRepository->count([]),
            'productCount' => $productRepository->count([]),
            'promoCount' => $productRepository->count(['isPromo' => true]),
            'lowStockCount' => $productRepository->countLowStock(5),
            'latestProducts' => $productRepository->findLatest(6),
            'categories' => $categoryRepository->findAllOrdered(),
        ]);
    }
}
