<?php

namespace App\Controller;
use App\Form\ResetPasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use App\Repository\UsersRepository;
use App\Service\SendMailService;
use App\Form\SearchType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils,Request $request): Response
    {
        // if ($this->getUser()) {
        //     return $this->redirectToRoute('target_path');
        // }

        $form = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $form->handleRequest($request);


        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        // Get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();
        // Last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', ['last_username' => $lastUsername, 'error' => $error,'form' => $form->createView(),]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route(path: '/forgot', name: 'forgot_password')]
    public function forgotPassword(
        Request $request,
        UsersRepository $usersRepository,
        TokenGeneratorInterface $tokenGenerator,
        EntityManagerInterface $entityManager,
        SendMailService $mail
    ): Response {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        $searchForm = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $searchForm->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Find user by email address
            $user = $usersRepository->findOneByEmail($form->get('email')->getData());
            
            if ($user) {
                // Generate a token for password reset
                $token = $tokenGenerator->generateToken();
                if (!$token) {
                    $this->addFlash('danger', 'Could not generate reset token.');
                    return $this->redirectToRoute('forgot_password');
                }
                $user->setResetToken($token);
                $entityManager->persist($user);
                $entityManager->flush();

                // Generate password reset URL
                $url = $this->generateUrl('reset_password', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

                // Prepare email context
                $context = compact('url', 'user');

                // Send the email
                $mail->send(
                    'oussemaderwish@gmail.com',  // Sender's email
                    $user->getEmail(),          // Recipient's email
                    'Reset Password',           // Email subject
                    'emails/password_reset.html.twig', // Email template path
                    $context                    // Template context data
                );

                $this->addFlash('success', 'An email has been sent to you with a link to reset your password.');
                return $this->redirectToRoute('app_login');
            }

            // If user not found
            $this->addFlash('danger', 'Problem Found! Please try again.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password_request.html.twig', ['requestPassForm' => $form->createView(),'form' => $searchForm->createView(),]);
    }

    #[Route(path: '/forgot/{token}', name: 'reset_password')]
    public function resetPassword(
        string $token,
        Request $request,
        UsersRepository $usersRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
        ): Response
    {
        // Add your logic here


        $searchForm = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $searchForm->handleRequest($request);


        //verify if we had the token in the database
        $user = $usersRepository->findOneByResetToken($token);
        if ($user) {
            $form = $this->createForm(ResetPasswordFormType::class);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                //del token
                $user->setResetToken('');
                $user->setPassword($passwordHasher->hashPassword($user, $form->get('password')->getData()));
                $entityManager->persist($user);
                $entityManager->flush();
                $this->addFlash('success', 'Your password has been reset');
                return $this->redirectToRoute('app_login');
            }

            return $this->render('security/reset_password.html.twig', [
                'passForm' => $form->createView(),
                'form' => $searchForm->createView(),
            ]);
        }

            



        
            $this->addFlash('danger', 'Token not found');
            return $this->redirectToRoute('app_login', [
                'form' => $searchForm->createView(),
            ]);



    }
}