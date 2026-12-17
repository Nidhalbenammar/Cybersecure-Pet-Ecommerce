<?php

namespace App\Controller\Admin;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\AdoptionAnimalRepository;
use App\Repository\AdoptionRequestRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class DashboardController extends AbstractController
{
    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        AdoptionAnimalRepository $animalRepository,
        AdoptionRequestRepository $requestRepository
    ): Response {
        return $this->render('admin/dashboard/index.html.twig', [
            // Existing store statistics
            'categoryCount' => $categoryRepository->count([]),
            'productCount' => $productRepository->count([]),
            'promoCount' => $productRepository->count(['isPromo' => true]),
            'lowStockCount' => $productRepository->countLowStock(5),
            'latestProducts' => $productRepository->findLatest(6),
            'categories' => $categoryRepository->findAllOrdered(),

            // Adoption statistics
            'totalAnimals' => $animalRepository->count([]),
            'availableAnimals' => $animalRepository->count(['status' => 'available']),
            'pendingRequests' => $requestRepository->count(['status' => 'pending']),
            'acceptedRequests' => $requestRepository->count(['status' => 'accepted']),
        ]);
    }
}
