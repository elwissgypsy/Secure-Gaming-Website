<?php

namespace App\Controller;


use App\Entity\Orders;
use App\Entity\OrdersDetails;
use App\Form\SearchType;
use App\Repository\ProductsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;



#[Route('/commands', name: 'app_orders_')]
class OrdersController extends AbstractController
{
    #[Route('/add', name: 'add')]
    public function add(Request $request,SessionInterface $session,ProductsRepository $productsRepository,EntityManagerInterface $em): Response
    {
    

        $this->denyAccessUnlessGranted('ROLE_USER');

        $form = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $form->handleRequest($request);


        $panier = $session->get('panier', []);

        if ($panier === []) {
            $this->addFlash('message', 'your panier is empty');
            return $this->redirectToRoute('main');
        }

        // Le panier n'est pas vide, on crée la commande
        $order = new Orders();

        // On remplit la commande
        $order->setUsers($this->getUser());
        $order->setReference(uniqid());



        foreach ($panier as $item => $quantity) {
            $orderDetails = new OrdersDetails();

            // On va chercher le produit
            $product = $productsRepository->find($item);
            
            $price = $product->getPrice();

            // On crée le détail de commande
            $orderDetails->setProducts($product);
            $orderDetails->setPrice($price);
            $orderDetails->setQuantity($quantity);

        

            $order->addOrdersDetail($orderDetails);
        }

        // On persiste et on flush
        $em->persist($order);
        $em->flush();
        

        $session->remove('panier');

        $this->addFlash('message', 'your order has been registered');
        return $this->render('orders/index.html.twig', [
            'form' => $form->createView(),
            'stockIssues' => null,
        ]);
    }
}