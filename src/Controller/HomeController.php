<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/products/{slug}', name: 'app_product_details', methods: ['GET'])]
    public function productDetails(string $slug, ProductRepository $productRepository): Response
    {
        $product = $productRepository->findOneBy(['slug' => $slug]);
        if ($product === null) {
            throw $this->createNotFoundException('Product not found.');
        }

        return $this->render('home/product_details.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/products', name: 'app_products_catalog', methods: ['GET'])]
    public function products(
        Request $request,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
    ): Response {
        $categoryId = filter_var($request->query->getString('category'), FILTER_VALIDATE_INT);
        $categoryId = $categoryId !== false && $categoryId > 0 ? $categoryId : null;
        $sortOrder = $request->query->getString('sort');

        if (!in_array($sortOrder, ['price_asc', 'price_desc'], true)) {
            $sortOrder = '';
        }

        $categories = $categoryRepository->findAllOrdered();
        $products = $productRepository->findForCatalog($categoryId, $sortOrder);
        $productsByCategory = [];

        foreach ($products as $product) {
            $category = $product->getCategory();
            if ($category !== null) {
                $productsByCategory[$category->getId()][] = $product;
            }
        }

        $catalogSections = [];
        foreach ($categories as $category) {
            $categoryProducts = $productsByCategory[$category->getId()] ?? [];
            if ($categoryProducts !== []) {
                $catalogSections[] = [
                    'category' => $category,
                    'products' => $categoryProducts,
                ];
            }
        }

        return $this->render('home/products.html.twig', [
            'categories' => $categories,
            'catalogSections' => $catalogSections,
            'productCount' => count($products),
            'selectedCategoryId' => $categoryId,
            'sortOrder' => $sortOrder,
        ]);
    }
}
