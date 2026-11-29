<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/products', name: 'app_products_catalog', methods: ['GET'])]
    public function products(CategoryRepository $categoryRepository): Response
    {
        return $this->render('home/products.html.twig', [
            'categories' => $categoryRepository->findAllWithProducts(),
        ]);
    }
}
