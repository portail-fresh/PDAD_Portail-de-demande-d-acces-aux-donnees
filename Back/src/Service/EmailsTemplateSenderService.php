<?php

namespace App\Service;

use Twig\Environment;
use Psr\Log\LoggerInterface;
use Twig\Loader\ArrayLoader;



class EmailsTemplateSenderService
{
    protected MailjetService $mailer;
    private Environment $twig;
    protected LoggerInterface $logger;

    public function __construct(
        Environment    $twig,
        MailjetService $mailer,
        LoggerInterface $logger,
    ) {
        $this->mailer = $mailer;
        $this->twig = $twig;
        $this->logger = $logger;
    }

    public function emailTest($data): array
    {
        $this->logger->info('Tentative d\'envoi de l\'email  à : ' . $data['email']);
        dump('Tentative envoi email à : ' . $data['email']);
        try {
            $mailData = array(
                "to" => $data['email'],
                "subject" => "Vérification Email",
                "htmlTemplate" => "email_test",
                "text" => $this->twig->render("global/emails/layout_email.email.twig", [
                    "type" => "email_test",
                    "subject" => "Vérification Email",
                    "recipient" => $data['email'],
                    "data" => $data
                ]),
                "context" => [
                    'data' => $data
                ],
                "type" => "text/html"
            );
            $this->mailer->sendMail($mailData);
            $response = $this->mailer->sendMail($mailData);
            dump('Résultat envoi email : ', $response);
            $this->logger->info('Résultat envoi email : ' . json_encode($response));
            $success = $response['success'] ?? false;

            return ['status' => $success];
        } catch (\Exception $e) {
            // Return error message if sending email fails
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function sendNotificationEmail($email, $data)// Envoi d'un email de notification dynamique
    {
        try {
            // 1. On récupère le message déjà pré-remplacé avec str_replace
            $rawMessage = $data['message']; // contient du Twig : {% if list %}...

            // 2. On utilise un ArrayLoader temporaire pour compiler ce message avec Twig
            $loader = new ArrayLoader([
                'dynamic_email' => $rawMessage
            ]);
            $tempTwig = new Environment($loader);
            // 3. On exécute le rendu Twig avec les données nécessaires (comme 'list')
            $renderedMessage = $tempTwig->render('dynamic_email', [
                'list' => $data['list'] ?? [],
                'condition' => $data['condition'],
                'subConditions' => $data['subConditions'],
                'lienPortail' => $data['lienPortail']
            ]);

         
            // 4. Préparation de l'email
            $mailData = [
                "to" => $email,            
                "subject" => $data['subject'],
                "text" => $renderedMessage,
                "attachments" => [
                    "filePath" => $data['filePath'] ?? null,
                ]
            ];
            $this->mailer->sendEmailNotification($mailData);
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

}
