<?php

namespace App\Controller;


use App\Entity\Users;
use App\Form\RegistrationFormType;
use App\Repository\UsersRepository;
use App\Security\UsersAuthenticator;
use App\Form\SearchType;
use App\Service\JWTService;
use Psr\Log\LoggerInterface;
use App\Service\SendMailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        UserAuthenticatorInterface $userAuthenticator,
        UsersAuthenticator $usersAuthenticator,
        EntityManagerInterface $entityManager,
        SendMailService $mail,
        JWTService $jWT
    ): Response {
        $user = new Users();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);


        $searchForm = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $searchForm->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Encode the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Persist the new user to the database
            $entityManager->persist($user);
            $entityManager->flush();
            
            // generate jwt of the user
            $header = ['alg' => 'HS256', 'typ' => 'JWT'];
            $payload = ['user_id' => $user->getId()];

            //generate token
            $token = $jWT->generate($header,$payload,$this->getParameter('app.jwtsecret'));
            





            // Send a confirmation email to the user
            $mail->send(
                'connect@oussemaderwish.net',
                $user->getEmail(),
                'Account Activation',
                'register',
                compact('user','token')
            );

            // Automatically log in the user and redirect to the homepage
            return $userAuthenticator->authenticateUser(
                $user,
                $usersAuthenticator,
                $request
            ) ?: $this->redirectToRoute('main');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
            'form' => $searchForm->createView(),
        ]);
    }


    #[Route('/verify/{token}', name: 'verify_user')]
    public function verifyUser(string $token, JWTService $jwtService, UsersRepository $usersRepository, EntityManagerInterface $entityManager,Request $request ): Response
    {

        $searchForm = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $searchForm->handleRequest($request);

        // Decode the token
        $decoded = $jwtService->decode($token);

        if (!$decoded) {
            throw new AccessDeniedException('Invalid token');
        }

        // Find the user by ID
        $user = $usersRepository->find($decoded['user_id']);

        if (!$user) {
            throw new AccessDeniedException('User not found');
        }

        // Verify the user
        $user->setIsVerified(true);
        $entityManager->persist($user);
        $entityManager->flush();

        // Redirect to profile page
        return $this->redirectToRoute('profile_index');
    }
    
    #[Route('/renvoiverif', name: 'resend_verif',methods: ['GET', 'POST'])]
    public function resendVerif(UsersRepository $usersRepository, SendMailService $mail, JWTService $jWT, LoggerInterface $logger,Request $request): Response
    {

        $searchForm = $this->createForm(SearchType::class); // Création du formulaire de recherche
        $searchForm->handleRequest($request);

        
        $user = $this->getUser();
        if (!$user instanceof Users) {
            throw new \Exception("Expected instance of Users, got: " . get_class($user));
        }
        
        if (!$user) {
            $this->addFlash('error', 'You must be connected to access this page.');
            return $this->redirectToRoute('app_login');
        }
        
        if ($user->getIsVerified()) {
            $this->addFlash('warning', 'Your account is already verified.');
            return $this->redirectToRoute('profile_index');
        }
        
        // Generate JWT for user verification link
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $payload = ['user_id' => $user->getId()];
        
        // Generate token
        $token = $jWT->generate($header, $payload, $this->getParameter('app.jwtsecret'));

        // Log the token and email
        $logger->info('Generated token: ' . $token);
        $logger->info('Sending email to: ' . $user->getEmail());

        // Send the verification email
        $mail->send(
            'connect@oussemaderwish.net',
            $user->getEmail(),
            'Account Activation',
            '/emails/register.html.twig',  // Make sure your email template exists as 'register.html.twig'
            compact('user', 'token')
        );
        
        $this->addFlash('success', 'Verification email sent.');
        return $this->redirectToRoute('main');
    }





}
