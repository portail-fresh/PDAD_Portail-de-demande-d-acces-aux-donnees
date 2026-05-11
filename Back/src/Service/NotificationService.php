<?php

namespace App\Service;

use App\Entity\NotificationText;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{

    public function __construct(
        private EntityManagerInterface $em,
        private EmailsTemplateSenderService $emailsTemplateSenderService,
        private string $lienPortail,
    ) {
    }

    public function sendNotificationEmail(?string $email, int $notificationTextId, ?array $data, ?array $list, $condition = null, ?array $subConditions = []): void
    {
        $notificationText = $this->em->getRepository(NotificationText::class)->find($notificationTextId);

        $message = $notificationText->getContentEmail(); // $message = "Bonjour firstName, vous avez une nouvelle notification."
        foreach ($data as $key => $value) { // $key = $firstName, $value = firstName
            $message = str_replace($key, $value, $message); // $message = "Bonjour firstName, vous avez une nouvelle notification."
        }
        $subject = $notificationText->getObjectEmail(); // $object = "Nouvelle notification"
        foreach ($data as $key => $value) { // $key = $object, $value = "Nouvelle notification"
            $subject = str_replace($key, $value, $subject); // $object = "Bonjour firstName, vous avez une nouvelle notification."
        }
        $filePath = isset($data['$filePath']) ? $data['$filePath'] : null;
        $link = isset($data['$link']) ? $data['$link'] : null;

        $lienPortail = $this->lienPortail;

        // Préparation des données pour l'envoi de l'email
        $data['subject'] = $subject;
        $data['message'] = $message;
        $data['filePath'] = $filePath;
        $data['link'] = $link;
        $data['list'] = $list;
        $data['condition'] = $condition;
        $data['subConditions'] = $subConditions; 
        $data['lienPortail'] = $lienPortail;
        $this->emailsTemplateSenderService->sendNotificationEmail($email, $data);
    }
}
