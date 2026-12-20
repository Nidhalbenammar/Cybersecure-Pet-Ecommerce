<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Entity\Donation;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Repository\AdoptionAnimalRepository;
use App\Repository\AdoptionRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        AdoptionRequestRepository $requestRepository,
        EntityManagerInterface $entityManager
    ): Response {

        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $userRepository = $entityManager->getRepository(User::class);
        $donationRepository = $entityManager->getRepository(Donation::class);

        return $this->render('admin/dashboard/index.html.twig', [

            // Boutique
            'categoryCount' => $categoryRepository->count([]),
            'productCount' => $productRepository->count([]),
            'promoCount' => $productRepository->count(['isPromo' => true]),
            'lowStockCount' => $productRepository->countLowStock(5),
            'latestProducts' => $productRepository->findLatest(6),
            'categories' => $categoryRepository->findAllOrdered(),

            // Adoption
            'totalAnimals' => $animalRepository->count([]),
            'availableAnimals' => $animalRepository->count(['status' => 'available']),
            'pendingRequests' => $requestRepository->count(['status' => 'pending']),
            'acceptedRequests' => $requestRepository->count(['status' => 'accepted']),

            // Utilisateurs
            'userCount' => $userRepository->count([]),

            // Dons
            'donationCount' => $donationRepository->count([]),
            'pendingDonations' => $donationRepository->count(['status' => 'pending']),
            'approvedDonations' => $donationRepository->count(['status' => 'approved']),
        ]);
    }
}
