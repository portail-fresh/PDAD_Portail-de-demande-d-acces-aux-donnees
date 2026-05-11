<?php

namespace App\Repository;

use App\Entity\UserProfileMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserProfileMessage>
 */
class UserProfileMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserProfileMessage::class);
    }

    /**
    * Récupération des messagesNotifications liés à un utilisateur par application
    * @return UserProfileMessage[] Returns an array of UserProfileMessage objects
    */
    public function getMessageNotificationProfiles(int $userId, int $applicationId): array
    {
        return $this->createQueryBuilder('upn')
            ->select('upn')
            ->leftJoin('upn.receiverProfile', 'up')
            ->leftJoin('upn.application', 'app')
            ->leftJoin('up.user', 'u')
            ->where('u.id = :userId')
            ->setParameter('userId', $userId)
            ->andWhere('app.id = :applicationId')
            ->setParameter('applicationId', $applicationId)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère le nombre de messages non lus par utilisateur pour une application
     */
    public function getUnreadMessageCountByUser(int $applicationId, int $userId): int
    {
        return (int) $this->createQueryBuilder('upn')
            ->select('COUNT(upn.id)')
            ->leftJoin('upn.receiverProfile', 'up')
            ->leftJoin('up.user', 'u')
            ->leftJoin('upn.application', 'app')
            ->where('upn.seen = false')
            ->andWhere('app.id = :applicationId')
            ->setParameter('applicationId', $applicationId)
            ->andWhere('u.id = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->getSingleScalarResult();
    }



}
