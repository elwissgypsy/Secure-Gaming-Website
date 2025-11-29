<?php 

namespace App\Controller\Admin;

use App\Repository\UsersRepository;
use App\Repository\ProductsRepository;
use App\Repository\OrdersDetailsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin', name: 'admin_')]
class MainController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(
        UsersRepository $usersRepository,
        ProductsRepository $productsRepository,
        OrdersDetailsRepository $ordersDetailsRepository
    ): Response {
        // Fetch data from repositories
        $userWithMostOrders = $usersRepository->getUserWithMostOrders();
        $productWithMostStocks = $productsRepository->getProductWithMostStocks();
        $productWithLeastStocks = $productsRepository->getProductWithLeastStocks();
        $mostOrderedProduct = $ordersDetailsRepository->getMostOrderedProduct();
        $leastOrderedProduct = $ordersDetailsRepository->getLeastOrderedProduct();

        // Pass data to the Twig template
        return $this->render('admin/index.html.twig', [
            'userWithMostOrders' => $userWithMostOrders,
            'productWithMostStocks' => $productWithMostStocks,
            'productWithLeastStocks' => $productWithLeastStocks,
            'mostOrderedProduct' => $mostOrderedProduct,
            'leastOrderedProduct' => $leastOrderedProduct,
            
        ]);
    }
}
