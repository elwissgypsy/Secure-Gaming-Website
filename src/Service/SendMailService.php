<?php

namespace App\Service;


use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mailer\MailerInterface;
use Twig\Environment;

class SendMailService
{
    private $mailer;
    private $twig;

    public function __construct(MailerInterface $mailer, Environment $twig)
    {
        $this->mailer = $mailer;
        $this->twig = $twig;
    }

    public function send(
        string $from,
        string $to,
        string $subject,
        string $template,
        array $context
    ): void {
        try {
            // Create the email using TemplatedEmail
            $email = (new TemplatedEmail())
                ->from($from)
                ->to($to)
                ->subject($subject)
                ->htmlTemplate($template)  // Use htmlTemplate for rendering the template
                ->context($context);

            // Send the email
            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Log or handle the error
            error_log('Error sending email: ' . $e->getMessage());
        }
    }
}
