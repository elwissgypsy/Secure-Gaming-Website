<?php

namespace App\Controller;

use App\Entity\Products;
use App\Form\SearchType;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\ProductsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Psr\Log\LoggerInterface;

#[Route('/products', name: 'products_')]
class ProductsController extends AbstractController
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    #[Route('/', name: 'index')]
    public function index(Request $request, ProductsRepository $productsRepository): Response
    {
        // Create the form and handle the request
        $form = $this->createForm(SearchType::class);
        $form->handleRequest($request);

        $products = [];
        $noProductsFound = false;

        // Check if the form is submitted and valid
        if ($form->isSubmitted() && $form->isValid()) {
            $searchTerm = $form->get('search')->getData();

            // Sanitize the search term
            $searchTerm = $this->sanitizeSearchTerm($searchTerm);

            // Proceed if the search term is not empty
            if (!empty($searchTerm)) {
                // Fetch products based on the search term
                $products = $productsRepository->searchProductsByName($searchTerm);
                $productsCount = count($products);

                // Log the search result
                $this->logger->info(sprintf('Search term: "%s" - Found %d products.', $searchTerm, $productsCount));

                // Handle case when no products are found
                if ($productsCount === 0) {
                    $noProductsFound = true;
                } elseif ($productsCount === 1) {
                    // Redirect if exactly one product is found
                    return $this->redirectToRoute('products_details', ['slug' => $products[0]->getSlug()]);
                }
            }
        }

        return $this->render('products/index.html.twig', [
            'form' => $form->createView(),
            'products' => $products,
            'noProductsFound' => $noProductsFound,
        ]);
    }

    #[Route('/{slug}', name: 'details')]
    public function details(ProductsRepository $productsRepository, string $slug, Request $request): Response
    {
        // Create the form and handle the request
        $form = $this->createForm(SearchType::class);
        $form->handleRequest($request);

        // Fetch the product by slug
        $product = $productsRepository->findOneBySlugWithImages($slug);

        // Throw an exception if the product is not found
        if (!$product) {
            throw $this->createNotFoundException(sprintf('Product with slug "%s" not found.', $slug));
        }

        return $this->render('products/details.html.twig', [
            'product' => $product,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/search', name: 'search')]
    public function navSearch(Request $request, ProductsRepository $productsRepository): Response
    {
        // Get the search term from the query string
        $searchTerm = $request->query->get('search', '');

        // Sanitize the search term
        $searchTerm = $this->sanitizeSearchTerm($searchTerm);

        // Log the search term
        $this->logger->info('Search term received: ' . $searchTerm);

        // If search term exists, attempt to find the product or show no results
        if (!empty($searchTerm)) {
            // Search for the product by name
            $product = $productsRepository->findOneBy(['name' => $searchTerm]);

            if ($product) {
                // Redirect to product details if found
                return $this->redirectToRoute('products_details', ['slug' => $product->getSlug()]);
            }

            // If no product is found, render the index with no products
            return $this->render('products/index.html.twig', [
                'form' => $this->createForm(SearchType::class)->createView(),
                'products' => [],  // No products found
                'noProductsFound' => true,
            ]);
        }

        // If no search term is given, redirect to the index
        return $this->redirectToRoute('products_index');
    }

    /**
     * Helper method to sanitize the search term
     */
    private function sanitizeSearchTerm($searchTerm): string
    {
        // If it's an array (e.g. multiple search terms from a multi-select or autocomplete), join them
        if (is_array($searchTerm)) {
            $searchTerm = implode(' ', $searchTerm);
        }

        // Ensure the search term is a string and not a scalar type (e.g., object, array)
        if (!is_scalar($searchTerm)) {
            return '';
        }

        // Trim spaces and ensure it's a string
        return trim((string) $searchTerm);
    }
}
