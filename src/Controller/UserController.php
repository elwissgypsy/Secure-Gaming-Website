<?php

namespace App\Controller;

use App\Form\SearchType; // Ajout de l'import du formulaire
use App\Repository\OrdersRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; // Ajout de l'import de Request
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\User\UserInterface;

class UserController extends AbstractController
{
    #[Route('/profile', name: 'profile_index')]
    public function profile(UserInterface $user, OrdersRepository $ordersRepository, Request $request): Response
    {
        $form = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $form->handleRequest($request);

        $orderCount = $ordersRepository->count(['users' => $user]);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'order_count' => $orderCount,
            'form' => $form->createView(),
        ]);
    }
}