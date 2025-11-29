<?php

namespace App\Controller\Admin;

use App\Repository\ProductsRepository;
use Symfony\Component\HttpFoundation\Request;
use App\Entity\Products;
use App\Entity\Images;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\ProductsFormType;
use App\Service\PictureService;

use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/products', name: 'admin_products_')]
class ProductsController extends AbstractController
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route(path: '/', name: 'index')]
    public function index(ProductsRepository $productsRepository):Response
    {

        $products = $productsRepository->findAll();
        return $this->render('admin/products/index.html.twig',compact('products'));
    }

    #[Route(path: '/edition/{id}', name: 'edit')]
    public function edit(Products $products, Request $request, SluggerInterface $slugger, PictureService $pictureService,): Response
    {
        // Check permissions
        if (!$this->isGranted('ROLE_PRODUCT_ADMIN')) {
            return $this->redirectToRoute('access_denied');
        }

        // Convert price from cents to dollars
        $products->setPrice($products->getPrice() / 100);

        // Create and handle the form
        $productForm = $this->createForm(ProductsFormType::class, $products);
        $productForm->handleRequest($request);

        if ($productForm->isSubmitted() && $productForm->isValid()) {

            $images = $productForm->get('images')->getData();
            if (!empty($images)) {
                foreach ($images as $image) {
                    $fileName = $pictureService->add($image, 'products', 300, 300);

                    $img = new Images();
                    $img->setName($fileName);
                    $products->addImage($img);
                }
            }




            // Set slug and price
            $products->setSlug($slugger->slug($products->getName()));
            $products->setPrice($products->getPrice() * 100);

            $this->entityManager->flush();
            $this->addFlash('success', 'Product modified successfully');

            return $this->redirectToRoute('admin_products_index');
        }

        return $this->render('admin/products/edit.html.twig', [
            'productform' => $productForm->createView(),
            'product' => $products,
        ]);
    }

    #[Route(path: '/delete/{id}', name: 'del')]
    public function delete(Products $products): Response
    {
        // Check permissions
        if (!$this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('access_denied');
        }

        $this->entityManager->remove($products);
        $this->entityManager->flush();

        $this->addFlash('success', 'Product deleted successfully');
        return $this->redirectToRoute('admin_products_index');
    }



    #[Route('/delete/image/{id}', name: 'delete_image', methods: ['DELETE'])]
    public function deleteImage(Images $image, Request $request, EntityManagerInterface $em, PictureService $pictureService): JsonResponse
    {
        // Get the request content
        $data = json_decode($request->getContent(), true);

        if ($this->isCsrfTokenValid('delete' . $image->getId(), $data['_token'])) {
            // The csrf token is valid
            // Get the image name
            $name = $image->getName();

            if ($pictureService->delete($name, 'products', 300, 300)) {
                // Delete the image from the database
                $em->remove($image);
                $em->flush();

                return new JsonResponse(['success' => true], 200);
            }
            // Deletion failed
            return new JsonResponse(['error' => 'Deletion error'], 400);
        }

        return new JsonResponse(['error' => 'Invalid token'], 400);
    }


    #[Route(path: '/add', name: 'addProduct')]
    public function add(Request $request, SluggerInterface $slugger, PictureService $pictureService): Response
    {
        $product = new Products();

        // Create and handle the form
        $productForm = $this->createForm(ProductsFormType::class, $product);
        $productForm->handleRequest($request);

        if ($productForm->isSubmitted() && $productForm->isValid()) {
            // Handle images if any
            $images = $productForm->get('images')->getData();
            if (!empty($images)) {
                foreach ($images as $image) {
                    $fileName = $pictureService->add($image, 'products', 300, 300);

                    $img = new Images();
                    $img->setName($fileName);
                    $product->addImage($img);
                }
            }

            // Set slug and price
            $product->setSlug($slugger->slug($product->getName()));
            $product->setPrice($product->getPrice() * 100);

            $this->entityManager->persist($product);
            $this->entityManager->flush();

            $this->addFlash('success', 'Product added successfully');
            return $this->redirectToRoute('admin_products_index');
        }

        return $this->render('admin/products/add.html.twig', [
            'productform' => $productForm->createView(),
        ]);
    }
}
