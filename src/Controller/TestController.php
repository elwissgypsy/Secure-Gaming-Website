<?php

namespace App\Controller;

use App\Service\SendMailService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestController extends AbstractController
{
    #[Route('/test-email', name: 'test_email')]
    public function testEmail(SendMailService $mail): Response
    {
        $mail->send(
            'connect@oussemaderwish.net',
            'rbourgeois@club-internet.fr',
            'Test Email',
            'emails/register.html.twig',
            ['user' => (object)['firstname' => 'Test'], 'token' => 'test-token']
        );

        return new Response('Email sent');
    }
}