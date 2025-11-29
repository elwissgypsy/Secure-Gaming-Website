<?php 
// src/Controller/ProfileController.php
namespace App\Controller;

use App\Form\EditProfileFormType;
use App\Form\SearchType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

#[Route('/profile', name: 'profile_')]
class ProfileController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(Request $request): Response
    {
        // Ensure user is authenticated
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('You need to be logged in to view your profile.');
        }

        // Create search form if needed
        $form = $this->createForm(SearchType::class);
        $form->handleRequest($request);

        return $this->render('profile/index.html.twig', [
            'form' => $form->createView(),
            'controller_name' => 'User Profile',
            'user' => $user,  // Pass the user data for display
        ]);
    }

    #[Route('/edit', name: 'edit')]
    public function edit(Request $request): Response
    {
        // Ensure user is authenticated
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('You need to be logged in to edit your profile.');
        }

        // Create and handle the EditProfile form
        $form = $this->createForm(EditProfileFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Here you should persist the changes (e.g., save them to DB)
            // Assuming persistence is done elsewhere (like in a Doctrine service)
            return $this->redirectToRoute('profile_index');
        }

        return $this->render('profile/edit.html.twig', [
            'form' => $form->createView(),
            'controller_name' => 'Edit Profile',
        ]);
    }
}
