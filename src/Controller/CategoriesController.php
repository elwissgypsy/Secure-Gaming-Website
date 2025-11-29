<?php

namespace App\Controller;

use App\Entity\Categories;
use App\Repository\CategoriesRepository;
use App\Repository\ProductsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/categories', name: 'categories_')]
class CategoriesController extends AbstractController
{
    #[Route('/{slug}', name: 'list')]
    public function list(string $slug, CategoriesRepository $categoriesRepository, ProductsRepository $productsRepository, Request $request): Response
    {
        // Get the page number from the URL query string (default is 1)
        $page = $request->query->getInt('page', 1);
        $limit = 4; // Number of products per page

        // Fetch the category by slug using the repository
        $category = $categoriesRepository->findOneBy(['slug' => $slug]);

        // Check if the category exists
        if (!$category) {
            throw $this->createNotFoundException('Category not found');
        }

        // Fetch the paginated products for this category
        $productsPagination = $productsRepository->findProductsPaginated($page, $limit, $category->getSlug());

        // Extract products, total pages, and current page from the paginated result
        $products = $productsPagination['data'];
        $totalPages = $productsPagination['pages'];
        $currentPage = $productsPagination['page'];

        // Pass the category, products, and pagination info to the template
        return $this->render('categories/list.html.twig', [
            'category' => $category,
            'products' => $products,
            'pages' => $totalPages,
            'currentPage' => $currentPage,
        ]);
    }
}
