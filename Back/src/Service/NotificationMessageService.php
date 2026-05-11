<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\Message;
use App\Entity\UserProfileMessage;
use Doctrine\ORM\EntityManagerInterface;
use phpDocumentor\Reflection\Types\Integer;

class NotificationMessageService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    
    ) {}

    /**
     * Création notifications pour une liste de profils récepteurs
     *
     * @param array $receivers
     * @param Message $message
     * @return void
     */
    public function createNotificationForMessage(array $receivers, Message $message, Application $application): void
    {
        foreach ($receivers as $receiver) {
            $notification = new UserProfileMessage();
            $notification->setReceiverProfile($receiver);
            $notification->setSeen(false);
            $notification->setMessage($message);
            $this->entityManager->persist($notification);
            $notification->setApplication($application);
        }
    }

}
